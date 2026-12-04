<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentAccessRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['mine', 'others', 'all'])],
            'status' => [
                'nullable',
                Rule::in(['Draft', 'Pending', 'Approved', 'Authorized', 'Rejected']),
            ],
            'document_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $userId = $user->getKey();
        $isAdmin = $user->isAdmin();
        $activeTab = $filters['tab'] ?? 'all';
        $search = $filters['search'] ?? null;

        $documentQuery = Document::query()
            ->when($activeTab === 'mine', function (Builder $query) use ($userId): void {
                $query->where('Uploaded_By', $userId);
            })
            ->when($activeTab === 'others', function (Builder $query) use ($userId): void {
                $query->where('Uploaded_By', '!=', $userId);
            });

        if ($activeTab === 'all') {
            $documentQuery->accessibleTo($user);
        }

        $documentQuery->with(['uploader', 'approver']);
        if (! $isAdmin) {
            $documentQuery->with([
                'users' => fn ($users) => $users->whereKey($userId),
                'accessRequests' => fn ($query) => $query
                    ->where('Requester_ID', $userId)
                    ->where('Status', 'Pending'),
            ]);
        }

        $documents = $documentQuery
            ->when($filters['document_id'] ?? null, function (Builder $query, int|string $documentId): void {
                $query->whereKey($documentId);
            })
            ->when($filters['status'] ?? null, function (Builder $query, string $status): void {
                $query->where('Status', $status);
            })
            ->when($search, function (Builder $query, string $search) use ($user, $activeTab): void {
                $query->where(function (Builder $query) use ($search, $user, $activeTab): void {
                    $query->where('Title', 'like', "%{$search}%")
                        ->orWhere(function (Builder $descriptionQuery) use ($search, $user, $activeTab): void {
                            $descriptionQuery->where('Description', 'like', "%{$search}%");
                            if ($user->isStaff() && $activeTab === 'others') {
                                $descriptionQuery->whereIn(
                                    'Document_ID',
                                    Document::query()->accessibleTo($user)->select('Document_ID')
                                );
                            }
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('documents.index', [
            'documents' => $documents,
            'activeTab' => $activeTab,
            'status' => $filters['status'] ?? null,
            'documentId' => $filters['document_id'] ?? '',
            'search' => $search,
            'isAdmin' => $isAdmin,
            'pendingAccessRequests' => DocumentAccessRequest::query()
                ->with(['document', 'requester'])
                ->where('Status', 'Pending')
                ->when(! $isAdmin, function (Builder $query) use ($userId): void {
                    $query->whereHas('document', function (Builder $documents) use ($userId): void {
                        $documents->where('Uploaded_By', $userId);
                    });
                })
                ->latest()
                ->get(),
            'documentCounts' => [
                'mine' => Document::query()->where('Uploaded_By', $userId)->count(),
                'others' => Document::query()->where('Uploaded_By', '!=', $userId)->count(),
                'all' => Document::query()->accessibleTo($user)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('documents.create', [
            'memoPresets' => [
                'Informational Memos' => [
                    [
                        'title' => 'Scheduled Server / Network Maintenance Notice',
                        'type' => 'Internal Memo (Informational)',
                    ],
                    [
                        'title' => 'IT Security & Password Policy Update',
                        'type' => 'Internal Memo (Informational)',
                    ],
                    [
                        'title' => 'System / Software Upgrade Announcement',
                        'type' => 'Internal Memo (Informational)',
                    ],
                ],
                'Actionable Memos' => [
                    [
                        'title' => 'New Staff Account & Hardware Provisioning',
                        'type' => 'Internal Memo (Actionable)',
                    ],
                    [
                        'title' => 'IT Equipment Repair / Replacement Request',
                        'type' => 'Internal Memo (Actionable)',
                    ],
                    [
                        'title' => 'Network / Server Access Authorization Request',
                        'type' => 'Internal Memo (Actionable)',
                    ],
                ],
            ],
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $filePath = null;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('documents', 'local');
            if ($filePath === false) {
                throw new RuntimeException('The document attachment could not be stored.');
            }
        }

        try {
            $document = DB::transaction(function () use ($data, $filePath, $user, $isAdmin): Document {
                $status = $isAdmin
                    ? ($data['Types'] === 'Internal Memo (Informational)' ? 'Approved' : 'Authorized')
                    : 'Draft';
                $document = Document::query()->create([
                    'Title' => $data['Title'],
                    'Types' => $data['Types'],
                    'Description' => $data['Description'] ?? null,
                    'File_Path' => $filePath,
                    'Status' => $status,
                    'Uploaded_By' => $user->getKey(),
                    'Approved_By' => $isAdmin ? $user->getKey() : null,
                ]);

                if (! $isAdmin) {
                    $document->users()->attach($user->getKey(), ['access_role' => 'Author']);
                }

                ActivityLog::record(
                    $user,
                    'Document Upload',
                    "Uploaded document #{$document->getKey()}: {$document->Title} as {$status}."
                );

                return $document;
            });
        } catch (Throwable $exception) {
            if ($filePath !== null) {
                Storage::disk('local')->delete($filePath);
            }

            throw $exception;
        }

        return $isAdmin
            ? redirect()->route('documents.show', $document)
                ->with('success', "Document created as {$document->Status}.")
            : redirect()->route('documents.draft', $document)
                ->with('success', 'Document saved as a draft.');
    }

    public function show(Request $request, Document $document): View
    {
        abort_unless($document->hasDocumentAccess($request->user()), 403);

        return view('documents.show', [
            'document' => $document->load([
                'uploader',
                'approver',
                'tasks' => function ($tasks) use ($request, $document): void {
                    $user = $request->user();
                    if ($user->isStaff() && ! $document->users()->whereKey($user->getKey())->exists()) {
                        $tasks->where('tasks.User_ID', $user->getKey());
                    }
                    $tasks->with('assignedUser');
                },
            ]),
        ]);
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        abort_unless($document->hasDocumentAccess($request->user()), 403);
        abort_unless($document->File_Path && Storage::disk('local')->exists($document->File_Path), 404);

        return Storage::disk('local')->download(
            $document->File_Path,
            basename($document->File_Path)
        );
    }

}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->with('documents')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search').'%';
                $query->where(function ($userQuery) use ($term): void {
                    $userQuery->where('Username', 'like', $term)
                        ->orWhere('Email', 'like', $term);
                });
            })
            ->when($request->filled('Role'), fn ($query) => $query->where('Role', (string) $request->string('Role')))
            ->when($request->filled('Status'), fn ($query) => $query->where('Status', (string) $request->string('Status')))
            ->orderBy('Username')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'documents' => Document::query()->orderBy('Title')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', ['user' => new User]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());
        ActivityLog::record($request->user(), 'User Create', "Created {$user->Role} account {$user->Username}.");

        return redirect()->route('admin.users.index')->with('success', 'User account created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        if (blank($data['Password'] ?? null)) {
            unset($data['Password']);
        }

        $user->update($data);
        ActivityLog::record($request->user(), 'User Update', "Updated account {$user->Username}.");

        return redirect()->route('admin.users.index')->with('success', 'User account updated.');
    }

    public function updateDocuments(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'documents' => ['sometimes', 'array'],
            'documents.*' => [
                'integer',
                'distinct',
                Rule::exists('documents', 'Document_ID'),
            ],
        ]);
        $selectedDocumentIds = array_map('intval', $data['documents'] ?? []);

        DB::transaction(function () use ($selectedDocumentIds, $user, $request): void {
            $staff = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($staff->isStaff(), 422, 'Document access can only be managed for Staff accounts.');

            $viewerAccess = DB::table('user_document')
                ->where('User_ID', $staff->getKey())
                ->where('access_role', 'Viewer');
            if ($selectedDocumentIds === []) {
                $removedCount = $viewerAccess->delete();
            } else {
                $removedCount = $viewerAccess
                    ->whereNotIn('Document_ID', $selectedDocumentIds)
                    ->delete();
            }

            $currentAccess = DB::table('user_document')
                ->where('User_ID', $staff->getKey())
                ->lockForUpdate()
                ->get(['Document_ID', 'access_role'])
                ->keyBy('Document_ID');
            $addedCount = 0;

            foreach ($selectedDocumentIds as $documentId) {
                if ($currentAccess->has($documentId)) {
                    continue;
                }

                DB::table('user_document')->insert([
                    'User_ID' => $staff->getKey(),
                    'Document_ID' => $documentId,
                    'access_role' => 'Viewer',
                ]);
                $addedCount++;
            }

            ActivityLog::record(
                $request->user(),
                'User Document Access Update',
                "Updated document access for {$staff->Username}: {$addedCount} Viewer access granted, {$removedCount} removed."
            );
        });

        return redirect()->route('admin.users.index')->with('success', 'Staff document access updated.');
    }
}

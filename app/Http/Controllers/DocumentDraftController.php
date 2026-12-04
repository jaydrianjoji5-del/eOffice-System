<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentComment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class DocumentDraftController extends Controller
{
    public function show(Request $request, Document $document): View
    {
        $role = $this->participantRole($request->user(), $document);

        return view('documents.draft', [
            'document' => $document->load([
                'uploader',
                'approver',
                'collaborators',
                'tasks.assignedUser',
                'comments.user',
            ]),
            'teamMembers' => $document->users()
                ->wherePivotIn('access_role', ['Author', 'Collaborator'])
                ->orderBy('Username')
                ->get(),
            'collaboratorCandidates' => User::query()
                ->staff()
                ->active()
                ->where('User_ID', '!=', $request->user()->getKey())
                ->whereDoesntHave('documents', function (Builder $query) use ($document): void {
                    $query->whereKey($document->getKey());
                })
                ->orderBy('Username')
                ->get(),
            'isAuthor' => $role === 'Author',
            'isEditable' => in_array($document->Status, ['Draft', 'Rejected'], true),
        ]);
    }

    public function replaceFile(Request $request, Document $document): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $user = $request->user();
        $this->assertEditableParticipant($user, $document);

        $newFilePath = $request->file('file')->store('documents', 'local');
        if ($newFilePath === false) {
            throw new RuntimeException('The replacement attachment could not be stored.');
        }

        $oldFilePath = $document->File_Path;

        try {
            DB::transaction(function () use ($document, $newFilePath, $user): void {
                $lockedDocument = Document::query()
                    ->whereKey($document->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->assertEditableParticipant($user, $lockedDocument);

                $lockedDocument->update(['File_Path' => $newFilePath]);
                ActivityLog::record(
                    $user,
                    'Draft File Replace',
                    "Replaced the attachment for document #{$lockedDocument->getKey()}."
                );
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newFilePath);

            throw $exception;
        }

        if ($oldFilePath !== null && Storage::disk('local')->exists($oldFilePath)) {
            if (! Storage::disk('local')->delete($oldFilePath)) {
                throw new RuntimeException('The previous document attachment could not be removed.');
            }
        }

        return back()->with('success', 'Draft attachment replaced.');
    }

    public function inviteCollaborator(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate([
            'User_ID' => [
                'required',
                'integer',
                Rule::exists('users', 'User_ID')
                    ->where('Role', 'Staff')
                    ->where('Status', 'Active'),
            ],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($data, $document, $user): void {
            $lockedDocument = Document::query()
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $role = $this->participantRole($user, $lockedDocument);
            $this->assertEditable($lockedDocument);
            abort_unless($role === 'Author', 403);

            $collaborator = User::query()
                ->staff()
                ->active()
                ->whereKey($data['User_ID'])
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless((int) $collaborator->getKey() !== (int) $user->getKey(), 422);
            abort_unless(
                ! $lockedDocument->users()->whereKey($collaborator->getKey())->exists(),
                422,
                'This user already has access to the document.'
            );

            $lockedDocument->users()->attach($collaborator->getKey(), [
                'access_role' => 'Collaborator',
            ]);
            ActivityLog::record(
                $user,
                'Document Collaborator Invite',
                "Added {$collaborator->Username} to draft document #{$lockedDocument->getKey()}."
            );
        });

        return back()->with('success', 'Staff collaborator added.');
    }

    public function requestApproval(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($document, $user): void {
            $lockedDocument = Document::query()
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $role = $this->participantRole($user, $lockedDocument);
            $this->assertEditable($lockedDocument);
            abort_unless($role === 'Author', 403);

            $lockedDocument->update([
                'Status' => 'Pending',
                'Approved_By' => null,
            ]);
            ActivityLog::record(
                $user,
                'Document Submit',
                "Submitted document #{$lockedDocument->getKey()} for Admin review."
            );
        });

        return back()->with('success', 'Document submitted for Admin review.');
    }

    public function storeTask(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate([
            'Task_Description' => ['required', 'string', 'max:10000'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($data, $document, $user): void {
            $lockedDocument = Document::query()
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->assertEditableParticipant($user, $lockedDocument);

            $task = Task::query()->create([
                'Task_Description' => $data['Task_Description'],
                'Status' => 'Assigned',
                'User_ID' => $user->getKey(),
            ]);
            $task->documents()->attach($lockedDocument->getKey());

            ActivityLog::record(
                $user,
                'Draft Task Create',
                "Created task #{$task->getKey()} for draft document #{$lockedDocument->getKey()}."
            );
        });

        return back()->with('success', 'Draft task added.');
    }

    public function storeComment(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate([
            'Message' => ['required', 'string', 'max:5000'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($data, $document, $user): void {
            $lockedDocument = Document::query()
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->assertEditableParticipant($user, $lockedDocument);

            DocumentComment::query()->create([
                'Document_ID' => $lockedDocument->getKey(),
                'User_ID' => $user->getKey(),
                'Message' => $data['Message'],
            ]);
            ActivityLog::record(
                $user,
                'Draft Comment',
                "Added a comment to draft document #{$lockedDocument->getKey()}."
            );
        });

        return back()->with('success', 'Comment posted.');
    }

    public function comments(Request $request, Document $document): JsonResponse
    {
        $this->participantRole($request->user(), $document);
        $filters = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
        ]);

        $comments = $document->comments()
            ->with('user')
            ->when($filters['after'] ?? null, function (Builder $query, int|string $after): void {
                $query->where('Comment_ID', '>', $after);
            })
            ->get()
            ->map(fn (DocumentComment $comment): array => [
                'id' => $comment->getKey(),
                'username' => $comment->user->Username,
                'message' => $comment->Message,
                'created_at' => $comment->created_at->format('M j, Y g:i A'),
            ]);

        return response()->json($comments);
    }

    private function participantRole(User $user, Document $document): string
    {
        abort_unless($user->isActive() && $user->isStaff(), 403);

        $role = (int) $document->Uploaded_By === (int) $user->getKey()
            ? 'Author'
            : $document->users()
                ->whereKey($user->getKey())
                ->first()?->pivot->access_role;

        abort_unless(in_array($role, ['Author', 'Collaborator'], true), 403);

        return $role;
    }

    private function assertEditableParticipant(User $user, Document $document): void
    {
        $this->participantRole($user, $document);
        $this->assertEditable($document);
    }

    private function assertEditable(Document $document): void
    {
        abort_unless(
            in_array($document->Status, ['Draft', 'Rejected'], true),
            422,
            'This document is locked while awaiting review or after approval.'
        );
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentAccessRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DocumentAccessRequestController extends Controller
{
    public function store(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate([
            'Reason' => ['nullable', 'string', 'max:255'],
        ]);
        $requester = $request->user();
        abort_unless($requester->isStaff(), 403);

        $created = DB::transaction(function () use ($data, $document, $requester): bool {
            $lockedDocument = Document::query()
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(! $lockedDocument->hasDocumentAccess($requester), 409, 'You already have access to this document.');

            $pendingRequest = DocumentAccessRequest::query()
                ->where('Document_ID', $lockedDocument->getKey())
                ->where('Requester_ID', $requester->getKey())
                ->where('Status', 'Pending')
                ->lockForUpdate()
                ->first();
            if ($pendingRequest) {
                return false;
            }

            DocumentAccessRequest::query()->create([
                'Document_ID' => $lockedDocument->getKey(),
                'Requester_ID' => $requester->getKey(),
                'Reason' => $data['Reason'] ?? null,
                'Status' => 'Pending',
            ]);
            ActivityLog::record(
                $requester,
                'Document Access Request',
                "Requested access to document #{$lockedDocument->getKey()}."
            );

            return true;
        });

        return back()->with('success', $created
            ? 'Document access requested.'
            : 'Your access request is already pending.');
    }

    public function handle(Request $request, DocumentAccessRequest $accessRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
        ]);
        $handler = $request->user();

        DB::transaction(function () use ($accessRequest, $data, $handler): void {
            $lockedRequest = DocumentAccessRequest::query()
                ->whereKey($accessRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $document = Document::query()
                ->whereKey($lockedRequest->Document_ID)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $handler->isAdmin() || (int) $document->Uploaded_By === (int) $handler->getKey(),
                403
            );
            abort_unless($lockedRequest->Status === 'Pending', 422, 'This access request has already been handled.');

            $approved = $data['decision'] === 'approve';
            $lockedRequest->update([
                'Status' => $approved ? 'Approved' : 'Rejected',
                'Handled_By' => $handler->getKey(),
            ]);

            if ($approved && ! $document->users()->whereKey($lockedRequest->Requester_ID)->exists()) {
                $document->users()->attach($lockedRequest->Requester_ID, ['access_role' => 'Viewer']);
            }

            ActivityLog::record(
                $handler,
                $approved ? 'Document Access Approve' : 'Document Access Reject',
                ($approved ? 'Approved' : 'Rejected')
                    ." access request #{$lockedRequest->getKey()} for document #{$document->getKey()}."
            );
        });

        return back()->with('success', $data['decision'] === 'approve'
            ? 'Document access approved.'
            : 'Document access rejected.');
    }
}

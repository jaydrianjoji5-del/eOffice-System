<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewDocumentRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DocumentApprovalController extends Controller
{
    public function index(): View
    {
        return view('admin.documents.pending', [
            'documents' => Document::query()
                ->with('uploader')
                ->where('Status', 'Pending')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function review(ReviewDocumentRequest $request, Document $document): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($document, $data, $request): void {
            $document = Document::query()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($document->Status === 'Pending', 422, 'Only pending documents can be reviewed.');

            $approved = $data['decision'] === 'approve';
            $status = $document->Types === 'Internal Memo (Informational)' ? 'Approved' : 'Authorized';
            $document->update([
                'Status' => $approved ? $status : 'Rejected',
                'Approved_By' => $approved ? $request->user()->getKey() : null,
                'Revision_Notes' => $approved ? null : $data['Revision_Notes'],
            ]);

            ActivityLog::record(
                $request->user(),
                $approved ? 'Document Approve' : 'Document Reject',
                "Document #{$document->getKey()} {$document->Title} was "
                    .($approved ? "marked {$status}." : 'rejected with revision notes.')
            );
        });

        $document->refresh();

        return back()->with('success', $document->Status === 'Rejected'
            ? 'Document rejected with revision notes.'
            : "Document {$document->Status}.");
    }
}

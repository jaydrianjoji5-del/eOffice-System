<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentAccessRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return view('dashboard', [
                'totalDocumentCount' => Document::query()->count(),
                'pendingDocumentCount' => Document::query()->where('Status', 'Pending')->count(),
                'activeTaskCount' => Task::query()->whereIn('Status', ['Assigned', 'In Progress'])->count(),
                'activeUserCount' => User::query()->active()->count(),
                'pendingDocuments' => Document::query()->with('uploader')->where('Status', 'Pending')->latest()->limit(5)->get(),
                'pendingAccessRequests' => Schema::hasTable('document_access_requests')
                    ? DocumentAccessRequest::query()->with(['document', 'requester'])->where('Status', 'Pending')->latest()->limit(5)->get()
                    : null,
                'recentActivity' => ActivityLog::query()->with('user')->latest()->limit(5)->get(),
            ]);
        }

        $taskCounts = $user->tasks()->selectRaw('Status, COUNT(*) as aggregate')->groupBy('Status')->pluck('aggregate', 'Status');

        return view('dashboard', [
            'draftPendingCount' => $user->uploadedDocuments()->whereIn('Status', ['Draft', 'Pending'])->count(),
            'approvedAuthorizedCount' => $user->uploadedDocuments()->whereIn('Status', ['Approved', 'Authorized'])->count(),
            'activeTaskCount' => (int) ($taskCounts['Assigned'] ?? 0) + (int) ($taskCounts['In Progress'] ?? 0),
            'sharedDocumentCount' => $user->documents()->where('documents.Uploaded_By', '!=', $user->getKey())->count(),
            'drafts' => $user->uploadedDocuments()->whereIn('Status', ['Draft', 'Rejected'])->latest('updated_at')->limit(5)->get(),
            'activeTasks' => $user->tasks()->with(['documents' => fn ($query) => $query->accessibleTo($user)])
                ->whereIn('Status', ['Assigned', 'In Progress'])->latest('updated_at')->limit(5)->get(),
            'taskCounts' => $taskCounts,
        ]);
    }
}

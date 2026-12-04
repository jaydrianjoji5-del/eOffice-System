<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\Document;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request): View
    {
        $documents = $this->documentQuery($request)
            ->with(['uploader', 'approver'])
            ->latest('documents.created_at')
            ->get();
        $tasks = $this->taskQuery($request)
            ->with(['assignedUser', 'documents'])
            ->latest('tasks.created_at')
            ->get();

        return view('admin.reports.index', [
            'documents' => $documents,
            'tasks' => $tasks,
            'documentCounts' => $documents->countBy('Status'),
            'taskCounts' => $tasks->countBy('Status'),
        ]);
    }

    private function documentQuery(ReportFilterRequest $request): Builder
    {
        return Document::query()
            ->when($request->filled('from'), fn ($query) => $query->whereDate('documents.created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('documents.created_at', '<=', $request->date('to')))
            ->when($request->filled('Types'), fn ($query) => $query->where('Types', (string) $request->string('Types')))
            ->when($request->filled('Status'), fn ($query) => $query->where('Status', (string) $request->string('Status')))
            ->when($request->filled('Task_Status'), function ($query) use ($request) {
                $query->whereHas('tasks', fn ($tasks) => $tasks->where('tasks.Status', (string) $request->string('Task_Status')));
            });
    }

    private function taskQuery(ReportFilterRequest $request): Builder
    {
        return Task::query()
            ->when($request->filled('from'), fn ($query) => $query->whereDate('tasks.created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('tasks.created_at', '<=', $request->date('to')))
            ->when($request->filled('Task_Status'), fn ($query) => $query->where('tasks.Status', (string) $request->string('Task_Status')))
            ->when($request->filled('Types') || $request->filled('Status'), function ($query) use ($request) {
                $query->whereHas('documents', function (Builder $documents) use ($request): void {
                    $documents
                        ->when($request->filled('Types'), fn ($query) => $query->where('documents.Types', (string) $request->string('Types')))
                        ->when($request->filled('Status'), fn ($query) => $query->where('documents.Status', (string) $request->string('Status')));
                });
            });
    }
}

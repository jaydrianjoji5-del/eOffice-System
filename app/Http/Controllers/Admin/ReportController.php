<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request): View
    {
        return view('admin.reports.index', [
            'documents' => $this->reportQuery($request)->paginate(25)->withQueryString(),
        ]);
    }

    private function reportQuery(ReportFilterRequest $request): Builder
    {
        return Document::query()
            ->with(['uploader', 'approver', 'tasks.assignedUser'])
            ->when($request->filled('from'), fn ($query) => $query->whereDate('documents.created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('documents.created_at', '<=', $request->date('to')))
            ->when($request->filled('Types'), fn ($query) => $query->where('Types', $request->string('Types')))
            ->when($request->filled('Status'), fn ($query) => $query->where('Status', $request->string('Status')))
            ->when($request->filled('Task_Status'), function ($query) use ($request) {
                $query->whereHas('tasks', fn ($tasks) => $tasks->where('tasks.Status', (string) $request->string('Task_Status')));
            })
            ->latest('documents.created_at');
    }
}

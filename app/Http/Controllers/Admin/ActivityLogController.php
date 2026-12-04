<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityLogFilterRequest;
use App\Models\ActivityLog;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(ActivityLogFilterRequest $request): View
    {
        $logs = ActivityLog::query()
            ->with('user')
            ->when($request->validated('search'), function ($query, $search) {
                $term = '%'.$search.'%';
                $query->where(function ($searchQuery) use ($term): void {
                    $searchQuery->where('Action', 'like', $term)
                        ->orWhere('Description', 'like', $term)
                        ->orWhereHas('user', fn ($user) => $user->where('Username', 'like', $term));
                });
            })
            ->when($request->validated('Role'), fn ($query, $role) => $query->whereHas('user', fn ($user) => $user->where('Role', $role)))
            ->when($request->validated('from'), fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($request->validated('to'), fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity-logs.index', compact('logs'));
    }
}

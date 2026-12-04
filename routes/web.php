<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DocumentApprovalController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentAccessRequestController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentDraftController;
use App\Http\Controllers\TaskController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', RoleMiddleware::class.':Staff,Admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware(RoleMiddleware::class.':Admin')
        ->name('reports.index');

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::middleware(RoleMiddleware::class.':Staff')->group(function () {
        Route::get('/documents/{document}/draft', [DocumentDraftController::class, 'show'])
            ->name('documents.draft');
        Route::patch('/documents/{document}/draft/file', [DocumentDraftController::class, 'replaceFile'])
            ->name('documents.draft.file');
        Route::post('/documents/{document}/draft/collaborators', [DocumentDraftController::class, 'inviteCollaborator'])
            ->name('documents.draft.collaborators');
        Route::patch('/documents/{document}/draft/submit', [DocumentDraftController::class, 'requestApproval'])
            ->name('documents.draft.submit');
        Route::post('/documents/{document}/draft/tasks', [DocumentDraftController::class, 'storeTask'])
            ->name('documents.draft.tasks.store');
        Route::get('/documents/{document}/draft/comments', [DocumentDraftController::class, 'comments'])
            ->name('documents.draft.comments.index');
        Route::post('/documents/{document}/draft/comments', [DocumentDraftController::class, 'storeComment'])
            ->name('documents.draft.comments.store');
        Route::post('/documents/{document}/access-requests', [DocumentAccessRequestController::class, 'store'])
            ->name('documents.access-requests.store');
    });
    Route::patch('/document-access-requests/{accessRequest}', [DocumentAccessRequestController::class, 'handle'])
        ->name('document-access-requests.handle');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');

    Route::middleware(RoleMiddleware::class.':Staff')->group(function () {
        Route::get('/tasks/create', [TaskController::class, 'createSelf'])->name('tasks.create');
        Route::post('/tasks', [TaskController::class, 'storeSelf'])->name('tasks.store');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])
            ->name('tasks.status');
    });
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware(RoleMiddleware::class.':Admin')
        ->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}/documents', [UserController::class, 'updateDocuments'])
                ->name('users.documents.update');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index');
            Route::get('/documents/pending', [DocumentApprovalController::class, 'index'])
                ->name('documents.pending');
            Route::patch('/documents/{document}/review', [DocumentApprovalController::class, 'review'])
                ->name('documents.review');

            Route::get('/tasks/create', [TaskController::class, 'createAssigned'])->name('tasks.create');
            Route::post('/tasks', [TaskController::class, 'storeAssigned'])->name('tasks.store');
            Route::patch('/tasks/{task}/verify', [TaskController::class, 'verify'])
                ->name('tasks.verify');

            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        });
});

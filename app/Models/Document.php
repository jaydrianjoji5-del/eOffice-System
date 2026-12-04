<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    protected $table = 'documents';

    protected $primaryKey = 'Document_ID';

    protected $fillable = [
        'Title',
        'Types',
        'Description',
        'File_Path',
        'Status',
        'Revision_Notes',
        'Uploaded_By',
        'Approved_By',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'user_document',
            'Document_ID',
            'User_ID'
        )->withPivot('access_role');
    }

    public function collaborators(): BelongsToMany
    {
        return $this->users()->wherePivot('access_role', 'Collaborator');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'Uploaded_By', 'User_ID');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'Approved_By', 'User_ID');
    }

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(
            Task::class,
            'document_task',
            'Document_ID',
            'Task_ID'
        );
    }

    public function accessRequests(): HasMany
    {
        return $this->hasMany(DocumentAccessRequest::class, 'Document_ID', 'Document_ID');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DocumentComment::class, 'Document_ID', 'Document_ID')
            ->orderBy('created_at')
            ->orderBy('Comment_ID');
    }

    public function hasDocumentAccess(User $user): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isStaff()) {
            return false;
        }

        if ((int) $this->Uploaded_By === (int) $user->getKey()) {
            return true;
        }

        $hasPivotAccess = $this->relationLoaded('users')
            ? $this->users->contains(fn (User $member): bool => (int) $member->getKey() === (int) $user->getKey())
            : $this->users()->whereKey($user->getKey())->exists();

        return $hasPivotAccess
            || ($this->Types === 'Internal Memo (Informational)' && $this->Status === 'Approved');
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isActive() || (! $user->isAdmin() && ! $user->isStaff())) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $documents) use ($user): void {
            $documents->where('Uploaded_By', $user->getKey())
                ->orWhereHas('users', function (Builder $users) use ($user): void {
                    $users->where('users.User_ID', $user->getKey());
                })
                ->orWhere(function (Builder $publicDocuments): void {
                    $publicDocuments
                        ->where('Types', 'Internal Memo (Informational)')
                        ->where('Status', 'Approved');
                });
        });
    }
}

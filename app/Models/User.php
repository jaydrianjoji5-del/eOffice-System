<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $table = 'users';

    protected $primaryKey = 'User_ID';

    protected $fillable = [
        'Username',
        'Email',
        'Password',
        'Role',
        'Status',
    ];

    protected $hidden = [
        'Password',
    ];

    protected function casts(): array
    {
        return [
            'Password' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'Password';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->Password;
    }

    public function isAdmin(): bool
    {
        return $this->Role === 'Admin';
    }

    public function isStaff(): bool
    {
        return $this->Role === 'Staff';
    }

    public function isActive(): bool
    {
        return $this->Status === 'Active';
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(
            Document::class,
            'user_document',
            'User_ID',
            'Document_ID'
        )->withPivot('access_role');
    }

    public function collaboratedDocuments(): BelongsToMany
    {
        return $this->documents()->wherePivot('access_role', 'Collaborator');
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'Uploaded_By', 'User_ID');
    }

    public function approvedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'Approved_By', 'User_ID');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'User_ID', 'User_ID');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DocumentComment::class, 'User_ID', 'User_ID');
    }

    public function accessRequests(): HasMany
    {
        return $this->hasMany(DocumentAccessRequest::class, 'Requester_ID', 'User_ID');
    }

    public function handledAccessRequests(): HasMany
    {
        return $this->hasMany(DocumentAccessRequest::class, 'Handled_By', 'User_ID');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'User_ID', 'User_ID');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('Status', 'Active');
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('Role', 'Admin');
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->where('Role', 'Staff');
    }
}

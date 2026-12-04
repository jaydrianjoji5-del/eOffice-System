<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Task extends Model
{
    use HasFactory;

    protected $table = 'tasks';

    protected $primaryKey = 'Task_ID';

    protected $fillable = [
        'Task_Description',
        'Status',
        'User_ID',
    ];

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'User_ID', 'User_ID');
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(
            Document::class,
            'document_task',
            'Task_ID',
            'Document_ID'
        );
    }

    public function comments(): BelongsToMany
    {
        return $this->belongsToMany(
            DocumentComment::class,
            'document_task',
            'Task_ID',
            'Document_ID',
            'Task_ID',
            'Document_ID'
        );
    }
}

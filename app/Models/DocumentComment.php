<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentComment extends Model
{
    protected $table = 'document_comments';

    protected $primaryKey = 'Comment_ID';

    protected $fillable = [
        'Document_ID',
        'User_ID',
        'Message',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'Document_ID', 'Document_ID');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'User_ID', 'User_ID');
    }
}

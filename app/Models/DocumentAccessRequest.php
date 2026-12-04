<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class DocumentAccessRequest extends Model
{
    protected $table = 'document_access_requests';

    protected $primaryKey = 'Request_ID';

    protected $fillable = [
        'Document_ID',
        'Requester_ID',
        'Reason',
        'Status',
        'Handled_By',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'Document_ID', 'Document_ID');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'Requester_ID', 'User_ID');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'Handled_By', 'User_ID');
    }
}

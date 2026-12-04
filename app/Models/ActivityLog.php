<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $primaryKey = 'Log_ID';

    protected $fillable = [
        'User_ID',
        'Action',
        'Description',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'User_ID', 'User_ID');
    }

    public static function record(User $user, string $action, string $description): self
    {
        return self::create([
            'User_ID' => $user->getKey(),
            'Action' => $action,
            'Description' => $description,
        ]);
    }
}

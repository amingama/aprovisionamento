<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPresence extends Model
{
    protected $table = 'user_presence';
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'status',
        'show_last_seen',
        'last_seen_at',
        'typing_conversation_id',
        'typing_until',
    ];

    protected function casts(): array
    {
        return [
            'show_last_seen' => 'boolean',
            'last_seen_at' => 'datetime',
            'typing_until' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function effectiveStatus(): string
    {
        if ($this->status === 'offline') {
            return 'offline';
        }
        if (!$this->last_seen_at || $this->last_seen_at->lt(now()->subMinutes(5))) {
            return 'offline';
        }

        return $this->status;
    }
}

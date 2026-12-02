<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationMember extends Model
{
    protected $fillable = [
        'conversation_id',
        'user_id',
        'role',
        'is_archived',
        'is_muted',
        'is_favorite',
        'last_read_at',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
            'is_muted' => 'boolean',
            'is_favorite' => 'boolean',
            'last_read_at' => 'datetime',
            'joined_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'profile_photo_path',
        'password',
        'role_id',
        'direction_id',
        'division_id',
        'position',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function presence(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(UserPresence::class, 'user_id');
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_members')
            ->withPivot(['role', 'is_archived', 'is_muted', 'is_favorite', 'last_read_at', 'joined_at'])
            ->withTimestamps();
    }

    public function customPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot('allowed')
            ->withTimestamps();
    }

    public function isSuperadmin(): bool
    {
        return $this->role?->name === Role::SUPERADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role?->name === Role::ADMIN;
    }

    public function isUser(): bool
    {
        return $this->role?->name === Role::USER;
    }

    /**
     * Check module-level and action-level permission (View, Create, Edit, Delete, Approve, Export).
     */
    public function hasPermission(string $module, string $action = 'view'): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->isSuperadmin()) {
            return true;
        }

        $slug = "{$module}.{$action}";

        $override = $this->customPermissions()
            ->where('slug', $slug)
            ->first();

        if ($override !== null) {
            return (bool) $override->pivot->allowed;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->permissions()->where('slug', $slug)->exists();
    }

    public function profilePhotoUrl(): ?string
    {
        if (!$this->profile_photo_path) {
            return null;
        }

        return route('profile.photo', $this);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return $letters !== '' ? $letters : 'U';
    }
}

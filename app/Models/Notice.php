<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Notice extends Model
{
    use SoftDeletes;

    public const IMPORTANCE_LEVELS = [
        'NORMAL' => ['label' => 'NORMAL', 'desc' => 'Informasaun jerál', 'badge' => 'primary', 'border' => '#2563eb'],
        'IMPORTANTE' => ['label' => 'IMPORTANTE', 'desc' => 'Presiza atensaun', 'badge' => 'warning text-dark', 'border' => '#f59e0b'],
        'URJENTE' => ['label' => 'URJENTE', 'desc' => 'Presiza atensaun lalais', 'badge' => 'danger', 'border' => '#dc2626'],
        'KRÍTIKU' => ['label' => 'KRÍTIKU', 'desc' => 'Presiza asaun imediata', 'badge' => 'dark', 'border' => '#7f1d1d'],
    ];

    public const STATUS_LABELS = [
        'draft' => ['label' => 'Raskunhu', 'badge' => 'secondary'],
        'pending_approval' => ['label' => 'Hein Aprovasaun', 'badge' => 'warning text-dark'],
        'published' => ['label' => 'Publikadu', 'badge' => 'success'],
        'rejected' => ['label' => 'Rejeitadu', 'badge' => 'danger'],
        'archived' => ['label' => 'Arkivadu', 'badge' => 'dark'],
        'cancelled' => ['label' => 'Kanseladu', 'badge' => 'secondary'],
    ];

    protected $fillable = [
        'notice_category_id',
        'title',
        'content',
        'importance',
        'status',
        'requires_approval',
        'publication_date',
        'publication_time',
        'published_at',
        'valid_from',
        'valid_until',
        'publisher_name',
        'department_name',
        'target_scope',
        'direction_id',
        'division_id',
        'image_path',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'requires_approval' => 'boolean',
            'publication_date' => 'date',
            'published_at' => 'datetime',
            'valid_from' => 'date',
            'valid_until' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NoticeCategory::class, 'notice_category_id');
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(NoticeAttachment::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(NoticeRead::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(NoticeApproval::class);
    }

    public function scopeVisibleToUser(Builder $query, User $user): Builder
    {
        // Admin / Approver / Creator can see notices they authored or need to approve;
        // Published scope visibility applies to institution or user's direction/division.
        return $query->where(function (Builder $q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhere(function (Builder $pub) use ($user) {
                    if (!$user->hasPermission('papan_informasaun', 'approve') && !$user->isSuperadmin() && !$user->isAdmin()) {
                        $pub->where('status', 'published');
                    }
                    $pub->where(function (Builder $scopeQ) use ($user) {
                        $scopeQ->where('target_scope', 'institution');
                        if ($user->direction_id) {
                            $scopeQ->orWhere(function (Builder $dq) use ($user) {
                                $dq->where('target_scope', 'direction')->where('direction_id', $user->direction_id);
                            });
                        }
                        if ($user->division_id) {
                            $scopeQ->orWhere(function (Builder $dvq) use ($user) {
                                $dvq->where('target_scope', 'division')->where('division_id', $user->division_id);
                            });
                        }
                    });
                });
        });
    }

    public function scopeCurrentlyValid(Builder $query): Builder
    {
        $today = Carbon::today('Asia/Dili')->toDateString();

        return $query->where('status', 'published')
            ->where(function (Builder $q) use ($today) {
                $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $today);
            })
            ->where(function (Builder $q) use ($today) {
                $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $today);
            });
    }

    public function scopeExpired(Builder $query): Builder
    {
        $today = Carbon::today('Asia/Dili')->toDateString();

        return $query->where(function (Builder $q) use ($today) {
            $q->where('status', 'archived')
                ->orWhere(function (Builder $sub) use ($today) {
                    $sub->where('status', 'published')
                        ->whereNotNull('valid_until')
                        ->whereDate('valid_until', '<', $today);
                });
        });
    }

    public function isExpired(): bool
    {
        if ($this->status === 'archived') {
            return true;
        }
        if (!$this->valid_until) {
            return false;
        }

        return $this->valid_until->copy()->endOfDay()->lt(Carbon::today('Asia/Dili'));
    }

    public function isExpiringSoon(): bool
    {
        if ($this->status !== 'published' || !$this->valid_until) {
            return false;
        }
        $today = Carbon::today('Asia/Dili');
        $days = $today->diffInDays($this->valid_until->copy()->startOfDay(), false);

        return $days >= 0 && $days <= 3;
    }

    public function isUnreadFor(int $userId): bool
    {
        if ($this->relationLoaded('reads')) {
            return !$this->reads->contains(fn ($r) => (int) $r->user_id === $userId);
        }

        return !$this->reads()->where('user_id', $userId)->exists();
    }

    public function importanceMeta(): array
    {
        return self::IMPORTANCE_LEVELS[$this->importance] ?? self::IMPORTANCE_LEVELS['NORMAL'];
    }

    public function statusMeta(): array
    {
        return self::STATUS_LABELS[$this->status] ?? ['label' => $this->status, 'badge' => 'secondary'];
    }

    public function imageUrl(): ?string
    {
        if (!$this->image_path) {
            return null;
        }

        return route('notices.image', $this);
    }
}

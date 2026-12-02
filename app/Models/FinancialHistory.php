<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'procurement_process_id',
        'field_name',
        'previous_value',
        'new_value',
        'note',
        'changed_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_value' => 'decimal:2',
            'new_value' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function procurementProcess(): BelongsTo
    {
        return $this->belongsTo(ProcurementProcess::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

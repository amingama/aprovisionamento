<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Advance extends Model
{
    protected $fillable = [
        'procurement_process_id',
        'valor_pedidu_adiantamento',
        'data_pago_adiantamento',
        'porcento_adiantamento',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'valor_pedidu_adiantamento' => 'decimal:2',
            'data_pago_adiantamento' => 'date',
            'porcento_adiantamento' => 'decimal:2',
        ];
    }

    public function procurementProcess(): BelongsTo
    {
        return $this->belongsTo(ProcurementProcess::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

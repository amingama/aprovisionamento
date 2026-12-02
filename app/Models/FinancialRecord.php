<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialRecord extends Model
{
    protected $fillable = [
        'procurement_process_id',
        'orcamento_original',
        'alteracao_orcamento',
        'orcamento_contrato',
        'gasta',
        'selu_ona_actual',
        'balanco',
        'prosesu_ezekusaun',
        'klasifikasaun_desenpenho',
        'is_over_budget',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'orcamento_original' => 'decimal:2',
            'alteracao_orcamento' => 'decimal:2',
            'orcamento_contrato' => 'decimal:2',
            'gasta' => 'decimal:2',
            'selu_ona_actual' => 'decimal:2',
            'balanco' => 'decimal:2',
            'prosesu_ezekusaun' => 'decimal:4',
            'is_over_budget' => 'boolean',
        ];
    }

    public function procurementProcess(): BelongsTo
    {
        return $this->belongsTo(ProcurementProcess::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    protected $fillable = [
        'procurement_process_id',
        'contract_number',
        'data_hahu_kontratu',
        'data_remata_kontratu',
        'total_loron_kontratu',
        'total_loron_kontratu_label',
        'alterasaun_data',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'data_hahu_kontratu' => 'date',
            'data_remata_kontratu' => 'date',
            'alterasaun_data' => 'date',
            'total_loron_kontratu' => 'integer',
        ];
    }

    public function procurementProcess(): BelongsTo
    {
        return $this->belongsTo(ProcurementProcess::class);
    }

    public function dateChanges(): HasMany
    {
        return $this->hasMany(ContractDateChange::class)->orderByDesc('created_at');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

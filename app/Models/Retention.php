<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retention extends Model
{
    protected $fillable = [
        'procurement_process_id',
        'valor_retensaun',
        'pagamento_ba_retensaun',
        'data_pago_retensaun',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'valor_retensaun' => 'decimal:2',
            'data_pago_retensaun' => 'date',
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

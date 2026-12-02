<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    public const DOCUMENT_TYPES = [
        'Pedidu Aprovizionamentu',
        'PR',
        'CPV',
        'Dokumentu Konkursu',
        'Kontratu',
        'Ordem Kompra (PO)',
        'Fatura',
        'Komprovativu Pagamentu',
        'Dokumentu Seluk',
    ];

    protected $fillable = [
        'procurement_process_id',
        'document_type',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    public function procurementProcess(): BelongsTo
    {
        return $this->belongsTo(ProcurementProcess::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

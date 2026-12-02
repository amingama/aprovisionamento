<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProcurementProcess extends Model
{
    public const WORKFLOW_STATUSES = [
        'Raskunhu',
        'Submete ona',
        'Iha Análize',
        'Iha Aprovasaun',
        'Aprovadu',
        'Iha Konkursu',
        'Iha Kontratasaun',
        'Kontratu Asinadu',
        'Iha Ezekusaun',
        'Pagamentu',
        'Konkluidu',
        'Kanseladu',
    ];

    public const PROCUREMENT_CATEGORIES = [
        'Konkursu Publiku',
        'Solisitasaun Kotasaun',
        'Adjustu Direitu',
    ];

    public const STATUS_PROSESU_OPTIONS = [
        'On going',
        'Arquivo',
        'DNFPL',
    ];

    public const STATUS_OPTIONS = [
        'APROVADO',
        'PENDENTE',
        'REJEITADU',
        'KANSELADU',
    ];

    public const ADVANCE_PERCENTAGES = [25, 50, 75, 100];

    protected $fillable = [
        'no',
        'data_registo_iha_sistema',
        'numero_cpv',
        'numero_pr',
        'direction_id',
        'division_id',
        'program_id',
        'sub_program_id',
        'activity_id',
        'funding_source_id',
        'budget_category_id',
        'rubric_id',
        'sub_rubric_id',
        'location_id',
        'tinan',
        'nome_projecto',
        'ponto_fokal',
        'numero_po',
        'lokalizasaun_projetu',
        'prosesu_aprovisionamento',
        'company_id',
        'vendor_name_snapshot',
        'numero_telefone',
        'data_pago',
        'categoria',
        'observasaun',
        'status_prosesu',
        'assinatura',
        'nota_observasaun',
        'status',
        'workflow_status',
        'is_archived',
        'cancel_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'data_registo_iha_sistema' => 'date',
            'data_pago' => 'date',
            'tinan' => 'integer',
            'is_archived' => 'boolean',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function subProgram(): BelongsTo
    {
        return $this->belongsTo(SubProgram::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function fundingSource(): BelongsTo
    {
        return $this->belongsTo(FundingSource::class);
    }

    public function budgetCategory(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class);
    }

    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class);
    }

    public function subRubric(): BelongsTo
    {
        return $this->belongsTo(SubRubric::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function financialRecord(): HasOne
    {
        return $this->hasOne(FinancialRecord::class);
    }

    public function financialHistories(): HasMany
    {
        return $this->hasMany(FinancialHistory::class)->orderByDesc('created_at');
    }

    public function advance(): HasOne
    {
        return $this->hasOne(Advance::class);
    }

    public function retention(): HasOne
    {
        return $this->hasOne(Retention::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }

    public function contractDateChanges(): HasMany
    {
        return $this->hasMany(ContractDateChange::class)->orderByDesc('created_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ProcessStatusHistory::class)->orderByDesc('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->orderByDesc('created_at');
    }

    public function approval(): HasOne
    {
        return $this->hasOne(Approval::class)->latestOfMany();
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class)->orderByDesc('created_at');
    }

    public function hasFinancialOrApprovalHistory(): bool
    {
        $hasFinancial = $this->financialHistories()->exists()
            || ($this->financialRecord && ((float) $this->financialRecord->orcamento_original > 0 || $this->financialRecord->gasta !== null));

        $hasApproval = $this->approvals()->where('status', 'approved')->exists();

        return $hasFinancial || $hasApproval;
    }
}

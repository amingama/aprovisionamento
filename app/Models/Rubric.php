<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rubric extends Model
{
    protected $fillable = ['budget_category_id', 'code', 'name', 'name_en', 'full_label', 'full_label_en', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function budgetCategory(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class);
    }

    public function subRubrics(): HasMany
    {
        return $this->hasMany(SubRubric::class);
    }

    public function procurementProcesses(): HasMany
    {
        return $this->hasMany(ProcurementProcess::class);
    }
}

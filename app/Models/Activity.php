<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    protected $fillable = ['sub_program_id', 'code', 'name', 'full_label', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function subProgram(): BelongsTo
    {
        return $this->belongsTo(SubProgram::class);
    }

    public function procurementProcesses(): HasMany
    {
        return $this->hasMany(ProcurementProcess::class);
    }
}

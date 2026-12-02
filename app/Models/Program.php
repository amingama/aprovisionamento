<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = ['code', 'name', 'full_label', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function subPrograms(): HasMany
    {
        return $this->hasMany(SubProgram::class);
    }

    public function procurementProcesses(): HasMany
    {
        return $this->hasMany(ProcurementProcess::class);
    }
}

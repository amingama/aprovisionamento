<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = ['name', 'phone', 'address', 'nuit', 'email', 'status', 'notes'];

    public function procurementProcesses(): HasMany
    {
        return $this->hasMany(ProcurementProcess::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}

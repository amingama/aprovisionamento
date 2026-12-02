<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    public const ACTIONS = ['view', 'create', 'edit', 'delete', 'approve', 'export'];

    public const MODULES = [
        'dashboard' => 'Dashboard',
        'aprovisionamento' => 'Aprovizionamentu',
        'orcamento' => 'Orsamentu no Ezekusaun Finanseira',
        'contratos' => 'Kontratu sira',
        'adiantamento' => 'Adiantamentu',
        'retencao' => 'Retensaun',
        'fornecedores' => 'Fornesedór (Vendor)',
        'relatorios' => 'Relatóriu sira',
        'master_data' => 'Master Data',
        'utilizadores' => 'Jestaun Uzuáriu sira',
        'audit_trail' => 'Audit Trail',
        'configuracoes' => 'Konfigurasaun',
        'importacao' => 'Importasaun Excel',
        'mensajen' => 'Mensajen Internu',
        'papan_informasaun' => 'Papan Informasaun Digital',
    ];

    protected $fillable = ['module', 'action', 'slug', 'description'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions')->withTimestamps();
    }
}

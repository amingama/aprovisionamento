<?php

namespace Database\Seeders;

use App\Models\NoticeCategory;
use App\Models\Permission;
use App\Models\ProcessStatus;
use App\Models\ProcurementCategory;
use App\Models\ProcurementProcess;
use App\Models\ProcurementStage;
use App\Models\ProjectLocation;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WorkflowStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles (Tetum labels)
        $superadminRole = Role::updateOrCreate(
            ['name' => Role::SUPERADMIN],
            [
                'display_name' => 'Superadmin',
                'description' => 'Asesu totál ba sistema, jere uzuáriu sira, Master Data, importasaun/esportasaun, Audit Trail no konfigurasaun.',
            ]
        );

        $adminRole = Role::updateOrCreate(
            ['name' => Role::ADMIN],
            [
                'display_name' => 'Admin',
                'description' => 'Jere prosesu aprovizionamentu, kontratu, fornesedór, dashboard, relatóriu no esportasaun.',
            ]
        );

        $userRole = Role::updateOrCreate(
            ['name' => Role::USER],
            [
                'display_name' => 'Uzuáriu',
                'description' => 'Rejista prosesu foun, konsulta prosesu ne\'ebé autorizadu no edita ninia rejistu rasik.',
            ]
        );

        // 2. Permissions (Module x Action: view, create, edit, delete, approve, export)
        $actionLabels = [
            'view' => 'Haree',
            'create' => 'Kria',
            'edit' => 'Edita',
            'delete' => 'Hamoos',
            'approve' => 'Aprova',
            'export' => 'Esporta',
        ];

        $allPermissions = [];
        foreach (Permission::MODULES as $moduleKey => $moduleLabel) {
            foreach (Permission::ACTIONS as $action) {
                $slug = "{$moduleKey}.{$action}";
                $actLabel = $actionLabels[$action] ?? ucfirst($action);
                $allPermissions[$slug] = Permission::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'module' => $moduleKey,
                        'action' => $action,
                        'description' => "{$actLabel} - {$moduleLabel}",
                    ]
                );
            }
        }

        // Superadmin gets all permissions
        $superadminRole->permissions()->sync(collect($allPermissions)->pluck('id'));

        // Admin permissions
        $adminSlugs = [];
        foreach ([
            'dashboard' => ['view', 'export'],
            'aprovisionamento' => ['view', 'create', 'edit', 'delete', 'approve', 'export'],
            'orcamento' => ['view', 'create', 'edit', 'export'],
            'contratos' => ['view', 'create', 'edit', 'export'],
            'adiantamento' => ['view', 'create', 'edit', 'export'],
            'retencao' => ['view', 'create', 'edit', 'export'],
            'fornecedores' => ['view', 'create', 'edit', 'export'],
            'relatorios' => ['view', 'export'],
            'mensajen' => ['view', 'create', 'edit', 'delete'],
            'papan_informasaun' => ['view', 'create', 'edit', 'delete', 'approve', 'export'],
        ] as $module => $actions) {
            foreach ($actions as $action) {
                $adminSlugs[] = "{$module}.{$action}";
            }
        }
        $adminRole->permissions()->sync(
            collect($allPermissions)->only($adminSlugs)->pluck('id')
        );

        // User permissions
        $userSlugs = [];
        foreach ([
            'dashboard' => ['view'],
            'aprovisionamento' => ['view', 'create', 'edit'],
            'orcamento' => ['view'],
            'contratos' => ['view'],
            'adiantamento' => ['view'],
            'retencao' => ['view'],
            'fornecedores' => ['view'],
            'relatorios' => ['view'],
            'mensajen' => ['view', 'create', 'edit', 'delete'],
            'papan_informasaun' => ['view'],
        ] as $module => $actions) {
            foreach ($actions as $action) {
                $userSlugs[] = "{$module}.{$action}";
            }
        }
        $userRole->permissions()->sync(
            collect($allPermissions)->only($userSlugs)->pluck('id')
        );

        // 3. Initial System Users (Tetum names)
        User::updateOrCreate(
            ['email' => 'superadmin@mi.gov.tl'],
            [
                'name' => 'Super Administradór MI',
                'username' => 'superadmin',
                'password' => Hash::make(env('SEED_SUPERADMIN_PASS', 'AdminMI@2026')),
                'role_id' => $superadminRole->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@mi.gov.tl'],
            [
                'name' => 'Administradór Aprovizionamentu',
                'username' => 'admin.dna',
                'password' => Hash::make(env('SEED_ADMIN_PASS', 'AdminDNA@2026')),
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'tecnico@mi.gov.tl'],
            [
                'name' => 'Tékniku Aprovizionamentu',
                'username' => 'tecnico.dna',
                'password' => Hash::make(env('SEED_USER_PASS', 'TecnicoMI@2026')),
                'role_id' => $userRole->id,
                'is_active' => true,
            ]
        );

        // 4. Default System Settings (Tetum)
        $defaults = [
            ['institution_name', 'Ministériu Interiór', 'general', 'Naran ofisiál instituisaun nian'],
            ['unit_name', 'Diresaun-Jerál Finansa no Orsamentu / Diresaun Nasionál Aprovizionamentu', 'general', 'Unidade orgánika ne\'ebé responsavel'],
            ['currency_code', 'USD', 'financial', 'Moeda padraun ba valor finanseiru sira'],
            ['currency_symbol', '$', 'financial', 'Símbolu moeda nian'],
            ['countdown_alert_days_1', '30', 'contracts', 'Nivel alerta dahuluk molok kontratu ramata (loron)'],
            ['countdown_alert_days_2', '15', 'contracts', 'Nivel alerta daruak molok kontratu ramata (loron)'],
            ['countdown_alert_days_3', '7', 'contracts', 'Nivel alerta urjente molok kontratu ramata (loron)'],
            ['countdown_rule_confirmed', '0', 'contracts', 'Konfirmasaun pendente ba fórmula inkompletu AD no AF iha Excel'],
            ['advance_pct_rule_confirmed', '0', 'financial', 'Konfirmasaun pendente ba regra Koluna V (diferensa N9 vs V9 iha Excel)'],
            ['advance_pct_require_505', '1', 'financial', 'Restrinje porsentajen adiantamentu ba kategoria 505: Capital Development'],
            ['messaging_max_file_size_mb', '10', 'messaging', 'Limite másimu tamanhu arkivu iha Mensajen Internu (MB)'],
            ['messaging_edit_window_minutes', '15', 'messaging', 'Tempu másimu atu edita mensajen ne\'ebé haruka ona (minutu)'],
        ];

        foreach ($defaults as [$key, $value, $group, $desc]) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group, 'description' => $desc]
            );
        }

        // 5. AJ: LOKALIZASAUN PROJETU (Municípios Timor-Leste / INPUT_DATA)
        $projectLocations = [
            'Dili',
            'Aileu',
            'Ainaro',
            'Atauro',
            'Baucau',
            'Bobonaro',
            'Covalima',
            'Ermera',
            'Lautem',
            'Liquica',
            'Manatuto',
            'Manufahi',
            'Oecusse',
            'Viqueque',
            'National Region',
        ];
        foreach ($projectLocations as $idx => $locName) {
            ProjectLocation::updateOrCreate(
                ['name' => $locName],
                ['sort_order' => $idx + 1, 'is_active' => true]
            );
        }

        // 6. AK: PROSESU APROVISIONAMENTO (Etapas INPUT_DATA Excel)
        $stages = [
            'Submisaun Dokumentus',
            'Avaliasaun',
            'Publikasaun Tender',
            'Assina Kontratu',
            'Produs PO',
            'Pagamento',
        ];
        foreach ($stages as $idx => $stageName) {
            ProcurementStage::updateOrCreate(
                ['name' => $stageName],
                ['sort_order' => $idx + 1, 'is_active' => true]
            );
        }

        // 7. AO: CATEGORIA (Modalidade Aprovisionamento - INPUT_DATA Excel)
        $categoriesAo = [
            'Konkursu Publiku',
            'Solisitasaun Kotasaun',
            'Adjustu Direitu',
            'Material Eskritorio',
        ];
        foreach ($categoriesAo as $idx => $catName) {
            ProcurementCategory::updateOrCreate(
                ['name' => $catName],
                ['sort_order' => $idx + 1, 'is_active' => true]
            );
        }

        // 8. AQ: STATUS PROSESU (INPUT_DATA Excel)
        $processStatuses = [
            'On going',
            'Arquivo',
            'DNFPL',
        ];
        foreach ($processStatuses as $idx => $psName) {
            ProcessStatus::updateOrCreate(
                ['name' => $psName],
                ['sort_order' => $idx + 1, 'is_active' => true]
            );
        }

        // 9. Estadu Fluxu (Workflow Status)
        foreach (ProcurementProcess::WORKFLOW_STATUSES as $idx => $wfName) {
            WorkflowStatus::updateOrCreate(
                ['name' => $wfName],
                ['sort_order' => $idx + 1, 'is_active' => true]
            );
        }

        // 10. Kategoria Papan Informasaun Digital (Digital Notice Board)
        $noticeCategories = [
            ['ANUNSIU_OFISIAL', 'ANÚNSIU OFISIÁL', 'Anúnsiu ofisiál husi instituisaun', 'bi-megaphone-fill', 'primary'],
            ['KOMUNIKADU', 'KOMUNIKADU', 'Komunikadu importante', 'bi-broadcast', 'info'],
            ['AVIZU', 'AVIZU', 'Avizu ba funsionáriu sira', 'bi-exclamation-triangle-fill', 'warning'],
            ['REUNIAUN', 'REUNIAUN', 'Informasaun kona-ba reuniaun', 'bi-calendar-event-fill', 'success'],
            ['ATIVIDADE', 'ATIVIDADE', 'Programa no atividade instituisaun', 'bi-activity', 'primary'],
            ['FORMACAUN', 'FORMACAUN', 'Informasaun kona-ba formasaun', 'bi-mortarboard-fill', 'secondary'],
            ['FERIADU', 'FERIADU', 'Informasaun kona-ba feriadu no loron deskansu', 'bi-sun-fill', 'danger'],
            ['INFORMASAUN_JERAL', 'INFORMASAUN JERAL', 'Informasaun seluk ne\'ebé relevante', 'bi-info-circle-fill', 'dark'],
        ];
        foreach ($noticeCategories as $idx => [$code, $name, $desc, $icon, $color]) {
            NoticeCategory::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'description' => $desc,
                    'icon' => $icon,
                    'color' => $color,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}

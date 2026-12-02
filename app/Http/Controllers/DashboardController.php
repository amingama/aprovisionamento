<?php

namespace App\Http\Controllers;

use App\Models\BudgetCategory;
use App\Models\Company;
use App\Models\Direction;
use App\Models\Division;
use App\Models\FundingSource;
use App\Models\ProcurementProcess;
use App\Models\Program;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $data = $this->buildDashboardData($request);

        if ($request->wantsJson() || $request->boolean('ajax')) {
            return response()->json($data);
        }

        return view('dashboard.index', [
            'dashboard' => $data,
            'directions' => Direction::where('is_active', true)->orderBy('code')->get(),
            'fundingSources' => FundingSource::where('is_active', true)->orderBy('code')->get(),
            'budgetCategories' => BudgetCategory::where('is_active', true)->orderBy('code')->get(),
            'programs' => Program::where('is_active', true)->orderBy('code')->get(),
            'companies' => Company::where('status', 'active')->orderBy('name')->get(),
            'years' => ProcurementProcess::select('tinan')->whereNotNull('tinan')->distinct()->orderByDesc('tinan')->pluck('tinan'),
            'statuses' => ProcurementProcess::WORKFLOW_STATUSES,
            'filters' => $request->all(),
            'unreadMessages' => MessagingController::computeUnreadSummaryForUser($request->user()->id),
            'dashboardNotices' => NoticeController::computeDashboardNotices($request->user()),
            'unreadNotices' => NoticeController::computeUnreadSummary($request->user()),
        ]);
    }

    private function buildDashboardData(Request $request): array
    {
        $query = ProcurementProcess::query()
            ->with(['direction', 'division', 'budgetCategory', 'company', 'financialRecord', 'advance', 'retention', 'contract']);

        $this->applyFilters($query, $request);

        $processes = $query->get();

        $alertDays = (int) SystemSetting::getValue('countdown_alert_days_1', 30);
        $today = Carbon::today();

        $kpis = [
            'total_processos' => $processes->count(),
            'total_orcamento_original' => 0.0,
            'total_alteracoes_orcamento' => 0.0,
            'total_orcamento_contrato' => 0.0,
            'total_gasta' => 0.0,
            'total_selu_ona' => 0.0,
            'total_balanco' => 0.0,
            'processos_em_curso' => 0,
            'processos_concluidos' => 0,
            'processos_pendentes' => 0,
            'total_adiantamento' => 0.0,
            'total_retencao' => 0.0,
            'contratos_a_terminar' => 0,
            'contratos_expirados' => 0,
        ];

        $byDirection = [];
        $byDivision = [];
        $byStatus = [];
        $byCategory = [];
        $byMonth = [];
        $byVendor = [];

        foreach ($processes as $p) {
            $fin = $p->financialRecord;
            $adv = $p->advance;
            $ret = $p->retention;
            $con = $p->contract;

            $orig = (float) ($fin?->orcamento_original ?? 0);
            $alt = (float) ($fin?->alteracao_orcamento ?? 0);
            $cont = (float) ($fin?->orcamento_contrato ?? 0);
            $gasta = (float) ($fin?->gasta ?? 0);
            $selu = (float) ($fin?->selu_ona_actual ?? 0);
            $bal = (float) ($fin?->balanco ?? 0);

            $kpis['total_orcamento_original'] += $orig;
            $kpis['total_alteracoes_orcamento'] += $alt;
            $kpis['total_orcamento_contrato'] += $cont;
            $kpis['total_gasta'] += $gasta;
            $kpis['total_selu_ona'] += $selu;
            $kpis['total_balanco'] += $bal;
            $kpis['total_adiantamento'] += (float) ($adv?->valor_pedidu_adiantamento ?? 0);
            $kpis['total_retencao'] += (float) ($ret?->valor_retensaun ?? 0);

            $wf = $p->workflow_status ?? 'Raskunhu';
            if (in_array($wf, ['Konkluidu'], true) || strtolower((string) $p->status_prosesu) === 'arquivo') {
                $kpis['processos_concluidos']++;
            } elseif (in_array($wf, ['Raskunhu', 'Submete ona', 'Iha Análize', 'Iha Aprovasaun'], true)) {
                $kpis['processos_pendentes']++;
            } elseif ($wf !== 'Kanseladu') {
                $kpis['processos_em_curso']++;
            }

            if ($con?->data_remata_kontratu) {
                $days = (int) $today->diffInDays($con->data_remata_kontratu->copy()->startOfDay(), false);
                if ($days < 0) {
                    $kpis['contratos_expirados']++;
                } elseif ($days <= $alertDays) {
                    $kpis['contratos_a_terminar']++;
                }
            }

            // Grouping for charts
            $dirLabel = $p->direction?->name ?? 'Laiha Diresaun';
            $byDirection[$dirLabel] = ($byDirection[$dirLabel] ?? 0) + $cont;

            $divLabel = $p->division?->name ?? 'Laiha Divizaun';
            $byDivision[$divLabel] = ($byDivision[$divLabel] ?? 0) + 1;

            $byStatus[$wf] = ($byStatus[$wf] ?? 0) + 1;

            $catLabel = $p->budgetCategory?->name ?? 'Laiha Kategoria';
            $byCategory[$catLabel] = ($byCategory[$catLabel] ?? 0) + $cont;

            $monthKey = $p->data_registo_iha_sistema?->format('Y-m') ?? 'N/D';
            if (!isset($byMonth[$monthKey])) {
                $byMonth[$monthKey] = ['count' => 0, 'gasta' => 0.0, 'contrato' => 0.0];
            }
            $byMonth[$monthKey]['count']++;
            $byMonth[$monthKey]['gasta'] += $gasta;
            $byMonth[$monthKey]['contrato'] += $cont;

            $vendorLabel = $p->company?->name ?? $p->vendor_name_snapshot;
            if ($vendorLabel) {
                $byVendor[$vendorLabel] = ($byVendor[$vendorLabel] ?? 0) + $cont;
            }
        }

        ksort($byMonth);
        arsort($byVendor);
        $topVendors = array_slice($byVendor, 0, 10, true);
        arsort($byDirection);
        arsort($byDivision);

        $execPct = $kpis['total_orcamento_contrato'] > 0
            ? round(($kpis['total_selu_ona'] / $kpis['total_orcamento_contrato']) * 100, 2)
            : 0.0;

        return [
            'kpis' => $kpis,
            'execution_percent' => $execPct,
            'charts' => [
                'budget_by_direction' => [
                    'labels' => array_keys($byDirection),
                    'values' => array_values($byDirection),
                ],
                'processes_by_division' => [
                    'labels' => array_keys(array_slice($byDivision, 0, 10, true)),
                    'values' => array_values(array_slice($byDivision, 0, 10, true)),
                ],
                'processes_by_status' => [
                    'labels' => array_keys($byStatus),
                    'values' => array_values($byStatus),
                ],
                'budget_by_category' => [
                    'labels' => array_keys($byCategory),
                    'values' => array_values($byCategory),
                ],
                'monthly_evolution' => [
                    'labels' => array_keys($byMonth),
                    'counts' => array_column($byMonth, 'count'),
                    'payments' => array_column($byMonth, 'gasta'),
                    'contracts' => array_column($byMonth, 'contrato'),
                ],
                'execution_by_vendor' => [
                    'labels' => array_keys($topVendors),
                    'values' => array_values($topVendors),
                ],
                'financial_comparison' => [
                    'labels' => ['Orsamentu Kontratu', 'Gasta', 'Balansu'],
                    'values' => [
                        round($kpis['total_orcamento_contrato'], 2),
                        round($kpis['total_gasta'], 2),
                        round($kpis['total_balanco'], 2),
                    ],
                ],
                'prosesu_ezekusaun' => [
                    'executed' => $execPct,
                    'remaining' => max(0, round(100 - $execPct, 2)),
                ],
            ],
        ];
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        $user = $request->user();
        if ($user && $user->isUser() && $user->direction_id) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('created_by', $user->id)->orWhere('direction_id', $user->direction_id);
            });
        } elseif ($user && $user->isUser()) {
            $query->where('created_by', $user->id);
        }

        if ($request->filled('tinan')) {
            $query->where('tinan', $request->integer('tinan'));
        }
        if ($request->filled('direction_id')) {
            $query->where('direction_id', $request->integer('direction_id'));
        }
        if ($request->filled('division_id')) {
            $query->where('division_id', $request->integer('division_id'));
        }
        if ($request->filled('funding_source_id')) {
            $query->where('funding_source_id', $request->integer('funding_source_id'));
        }
        if ($request->filled('budget_category_id')) {
            $query->where('budget_category_id', $request->integer('budget_category_id'));
        }
        if ($request->filled('program_id')) {
            $query->where('program_id', $request->integer('program_id'));
        }
        if ($request->filled('sub_program_id')) {
            $query->where('sub_program_id', $request->integer('sub_program_id'));
        }
        if ($request->filled('activity_id')) {
            $query->where('activity_id', $request->integer('activity_id'));
        }
        if ($request->filled('workflow_status')) {
            $query->where('workflow_status', $request->input('workflow_status'));
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('data_registo_iha_sistema', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('data_registo_iha_sistema', '<=', $request->input('date_to'));
        }
    }
}

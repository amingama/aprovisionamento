<?php

namespace App\Http\Controllers;

use App\Models\BudgetCategory;
use App\Models\Company;
use App\Models\Direction;
use App\Models\FundingSource;
use App\Models\ProcurementProcess;
use App\Models\Program;
use App\Models\SystemSetting;
use App\Models\WorkflowStatus;
use App\Services\AuditService;
use App\Services\ExcelExportService;
use App\Services\FinancialCalculatorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const REPORTS = [
        'geral' => '1. Relatóriu Jerál Aprovizionamentu',
        'direcao' => '2. Relatóriu tuir Diresaun',
        'divisao' => '3. Relatóriu tuir Divizaun',
        'programa' => '4. Relatóriu tuir Programa',
        'sub-programa' => '5. Relatóriu tuir Sub Programa',
        'atividade' => '6. Relatóriu tuir Atividade',
        'categoria' => '7. Relatóriu tuir Kategoria Orsamentu',
        'rubrika' => '8. Relatóriu tuir Rubrika',
        'sub-rubrika' => '9. Relatóriu tuir Sub Rubrika',
        'fonte' => '10. Relatóriu tuir Fonte Finansamentu',
        'fornecedor' => '11. Relatóriu tuir Fornesedór',
        'orcamento-original' => '12. Relatóriu Orsamentu Orijenál',
        'alteracao-orcamento' => '13. Relatóriu Alterasaun Orsamentu',
        'orcamento-contrato' => '14. Relatóriu Orsamentu Kontratu',
        'gasta-selu-ona' => '15. Relatóriu Gasta no Selu Ona (Actual)',
        'balanco' => '16. Relatóriu Balansu',
        'prosesu-ezekusaun' => '17. Relatóriu Prosesu Ezekusaun',
        'adiantamento' => '18. Relatóriu Adiantamentu',
        'retencao' => '19. Relatóriu Retensaun',
        'contratos-a-terminar' => '20. Relatóriu Kontratu Besik Ramata',
        'contratos-expirados' => '21. Relatóriu Kontratu Ramata Ona',
        'processos-pendentes' => '22. Relatóriu Prosesu Pendente',
        'processos-concluidos' => '23. Relatóriu Prosesu Konkluidu',
        'assinatura-aprovacao' => '24. Relatóriu Asinatura no Aprovasaun',
    ];

    public function __construct(
        private readonly FinancialCalculatorService $calculator,
        private readonly ExcelExportService $excelExport,
        private readonly AuditService $audit
    ) {}

    public function index(Request $request, string $type = 'geral'): View
    {
        abort_unless(isset(self::REPORTS[$type]), 404);

        $query = $this->buildReportQuery($request, $type);
        $allMatching = (clone $query)->get();

        $totals = $this->computeTotals($allMatching);
        $groupedSummary = $this->computeGroupedSummary($allMatching, $type);

        $sortBy = $request->input('sort_by', 'no');
        $sortDir = $request->input('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
        if (in_array($sortBy, ['no', 'data_registo_iha_sistema', 'tinan', 'workflow_status', 'assinatura'], true)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderByDesc('no');
        }

        $processes = $query->paginate(20)->withQueryString();

        return view('reports.index', [
            'reports' => self::REPORTS,
            'currentType' => $type,
            'currentTitle' => self::REPORTS[$type],
            'processes' => $processes,
            'totals' => $totals,
            'groupedSummary' => $groupedSummary,
            'directions' => Direction::orderBy('code')->get(),
            'categories' => BudgetCategory::orderBy('code')->get(),
            'fundingSources' => FundingSource::orderBy('code')->get(),
            'programs' => Program::orderBy('code')->get(),
            'companies' => Company::orderBy('name')->get(),
            'statuses' => WorkflowStatus::where('is_active', true)->orderBy('sort_order')->pluck('name')->whenEmpty(fn () => collect(ProcurementProcess::WORKFLOW_STATUSES)),
            'calculator' => $this->calculator,
        ]);
    }

    public function exportExcel(Request $request, string $type): StreamedResponse
    {
        abort_unless(isset(self::REPORTS[$type]), 404);

        $processes = $this->buildReportQuery($request, $type)->orderBy('no')->get();
        $title = self::REPORTS[$type];

        $this->audit->log('relatorios', 'export', "Esportasaun Excel: {$title} (rejistu {$processes->count()}).");

        return $this->excelExport->exportProcesses($processes, $title, "relatoriu_{$type}_" . now()->format('Ymd_His') . '.xlsx');
    }

    public function exportPdf(Request $request, string $type)
    {
        abort_unless(isset(self::REPORTS[$type]), 404);

        $processes = $this->buildReportQuery($request, $type)->orderBy('no')->get();
        $totals = $this->computeTotals($processes);
        $groupedSummary = $this->computeGroupedSummary($processes, $type);
        $title = self::REPORTS[$type];

        $this->audit->log('relatorios', 'export', "Esportasaun PDF: {$title} (rejistu {$processes->count()}).");

        $pdf = Pdf::loadView('reports.pdf.processes', [
            'processes' => $processes,
            'totals' => $totals,
            'groupedSummary' => $groupedSummary,
            'title' => $title,
            'generatedAt' => now()->format('d/m/Y H:i'),
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("relatoriu_{$type}_" . now()->format('Ymd_His') . '.pdf');
    }

    private function buildReportQuery(Request $request, string $type): Builder
    {
        $query = ProcurementProcess::query()->with([
            'direction', 'division', 'program', 'subProgram', 'activity',
            'fundingSource', 'budgetCategory', 'rubric', 'subRubric',
            'company', 'financialRecord', 'advance', 'retention', 'contract', 'approval.approver',
        ]);

        $user = $request->user();
        if ($user && $user->isUser()) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('created_by', $user->id);
                if ($user->direction_id) {
                    $q->orWhere('direction_id', $user->direction_id);
                }
            });
        }

        // Report-specific constraints
        $today = Carbon::today()->toDateString();
        $alertDays = (int) SystemSetting::getValue('countdown_alert_days_1', 30);
        $soonLimit = Carbon::today()->addDays($alertDays)->toDateString();

        match ($type) {
            'adiantamento' => $query->whereHas('advance', fn ($q) => $q->whereNotNull('valor_pedidu_adiantamento')->orWhereNotNull('porcento_adiantamento')),
            'retencao' => $query->whereHas('retention', fn ($q) => $q->whereNotNull('valor_retensaun')->orWhereNotNull('pagamento_ba_retensaun')),
            'contratos-a-terminar' => $query->whereHas('contract', fn ($q) => $q->whereDate('data_remata_kontratu', '>=', $today)->whereDate('data_remata_kontratu', '<=', $soonLimit)),
            'contratos-expirados' => $query->whereHas('contract', fn ($q) => $q->whereDate('data_remata_kontratu', '<', $today)),
            'processos-pendentes' => $query->whereIn('workflow_status', ['Raskunhu', 'Submete ona', 'Iha Análize', 'Iha Aprovasaun']),
            'processos-concluidos' => $query->where('workflow_status', 'Konkluidu'),
            'alteracao-orcamento' => $query->whereHas('financialRecord', fn ($q) => $q->where('alteracao_orcamento', '!=', 0)),
            default => null,
        };

        // General Filters
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function (Builder $q) use ($s) {
                $q->where('no', 'like', "%{$s}%")
                    ->orWhere('numero_cpv', 'like', "%{$s}%")
                    ->orWhere('numero_pr', 'like', "%{$s}%")
                    ->orWhere('nome_projecto', 'like', "%{$s}%")
                    ->orWhere('vendor_name_snapshot', 'like', "%{$s}%");
            });
        }
        if ($request->filled('tinan')) {
            $query->where('tinan', $request->integer('tinan'));
        }
        if ($request->filled('direction_id')) {
            $query->where('direction_id', $request->integer('direction_id'));
        }
        if ($request->filled('budget_category_id')) {
            $query->where('budget_category_id', $request->integer('budget_category_id'));
        }
        if ($request->filled('funding_source_id')) {
            $query->where('funding_source_id', $request->integer('funding_source_id'));
        }
        if ($request->filled('program_id')) {
            $query->where('program_id', $request->integer('program_id'));
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        }
        if ($request->filled('workflow_status')) {
            $query->where('workflow_status', $request->input('workflow_status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('data_registo_iha_sistema', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('data_registo_iha_sistema', '<=', $request->input('date_to'));
        }

        return $query;
    }

    private function computeTotals($processes): array
    {
        return [
            'count' => $processes->count(),
            'orcamento_original' => $processes->sum(fn ($p) => (float) ($p->financialRecord?->orcamento_original ?? 0)),
            'alteracao_orcamento' => $processes->sum(fn ($p) => (float) ($p->financialRecord?->alteracao_orcamento ?? 0)),
            'orcamento_contrato' => $processes->sum(fn ($p) => (float) ($p->financialRecord?->orcamento_contrato ?? 0)),
            'gasta' => $processes->sum(fn ($p) => (float) ($p->financialRecord?->gasta ?? 0)),
            'selu_ona_actual' => $processes->sum(fn ($p) => (float) ($p->financialRecord?->selu_ona_actual ?? 0)),
            'balanco' => $processes->sum(fn ($p) => (float) ($p->financialRecord?->balanco ?? 0)),
            'adiantamento' => $processes->sum(fn ($p) => (float) ($p->advance?->valor_pedidu_adiantamento ?? 0)),
            'retencao' => $processes->sum(fn ($p) => (float) ($p->retention?->valor_retensaun ?? 0)),
        ];
    }

    private function computeGroupedSummary($processes, string $type): array
    {
        $groupAccessor = match ($type) {
            'direcao' => fn ($p) => $p->direction?->full_label ?? 'Laiha Diresaun',
            'divisao' => fn ($p) => $p->division?->full_label ?? 'Laiha Divizaun',
            'programa' => fn ($p) => $p->program?->full_label ?? 'Laiha Programa',
            'sub-programa' => fn ($p) => $p->subProgram?->full_label ?? 'Laiha Sub Programa',
            'atividade' => fn ($p) => $p->activity?->full_label ?? 'Laiha Atividade',
            'categoria' => fn ($p) => $p->budgetCategory?->full_label ?? 'Laiha Kategoria',
            'rubrika' => fn ($p) => $p->rubric?->full_label ?? 'Laiha Rubrika',
            'sub-rubrika' => fn ($p) => $p->subRubric?->full_label ?? 'Laiha Sub Rubrika',
            'fonte' => fn ($p) => $p->fundingSource?->full_label ?? 'Laiha Fonte',
            'fornecedor' => fn ($p) => $p->company?->name ?? $p->vendor_name_snapshot ?? 'Laiha Fornesedór',
            'assinatura-aprovacao' => fn ($p) => $p->assinatura ?? 'Seidauk Defini',
            default => null,
        };

        if (!$groupAccessor) {
            return [];
        }

        return $processes->groupBy($groupAccessor)->map(function ($group, $label) {
            return [
                'label' => $label,
                'count' => $group->count(),
                'orcamento_original' => $group->sum(fn ($p) => (float) ($p->financialRecord?->orcamento_original ?? 0)),
                'orcamento_contrato' => $group->sum(fn ($p) => (float) ($p->financialRecord?->orcamento_contrato ?? 0)),
                'gasta' => $group->sum(fn ($p) => (float) ($p->financialRecord?->gasta ?? 0)),
                'balanco' => $group->sum(fn ($p) => (float) ($p->financialRecord?->balanco ?? 0)),
            ];
        })->values()->all();
    }
}

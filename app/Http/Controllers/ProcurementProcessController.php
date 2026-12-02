<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Advance;
use App\Models\Approval;
use App\Models\Attachment;
use App\Models\BudgetCategory;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractDateChange;
use App\Models\Direction;
use App\Models\Division;
use App\Models\FinancialHistory;
use App\Models\FinancialRecord;
use App\Models\FundingSource;
use App\Models\Location;
use App\Models\ProcessStatus;
use App\Models\ProcessStatusHistory;
use App\Models\ProcurementCategory;
use App\Models\ProcurementProcess;
use App\Models\ProcurementStage;
use App\Models\Program;
use App\Models\ProjectLocation;
use App\Models\Retention;
use App\Models\Rubric;
use App\Models\SubProgram;
use App\Models\SubRubric;
use App\Models\WorkflowStatus;
use App\Services\AuditService;
use App\Services\ExcelExportService;
use App\Services\FinancialCalculatorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProcurementProcessController extends Controller
{
    public function __construct(
        private readonly FinancialCalculatorService $calculator,
        private readonly AuditService $audit,
        private readonly ExcelExportService $excelExport
    ) {}

    public function index(Request $request, ?string $scope = null): View
    {
        $query = $this->buildFilteredQuery($request, $scope);

        $processes = $query->orderByDesc('no')->paginate(20)->withQueryString();

        $scopeTitle = match ($scope) {
            'em-curso' => 'Prosesu La\'o Hela',
            'concluidos' => 'Prosesu Konkluidu',
            'pendentes' => 'Prosesu Pendente',
            'cancelados' => 'Prosesu Kanseladu',
            default => 'Lista Prosesu Aprovizionamentu',
        };

        return view('processes.index', [
            'processes' => $processes,
            'scope' => $scope,
            'scopeTitle' => $scopeTitle,
            'directions' => Direction::where('is_active', true)->orderBy('code')->get(),
            'categories' => BudgetCategory::where('is_active', true)->orderBy('code')->get(),
            'companies' => Company::where('status', 'active')->orderBy('name')->get(),
            'statuses' => $this->getWorkflowStatusOptions(),
            'calculator' => $this->calculator,
        ]);
    }

    public function create(Request $request): View
    {
        $nextNo = ((int) ProcurementProcess::max('no')) + 1;
        $dirId = $request->old('direction_id');
        $progId = $request->old('program_id');
        $subProgId = $request->old('sub_program_id');
        $catId = $request->old('budget_category_id');
        $rubId = $request->old('rubric_id');

        return view('processes.create', [
            'nextNo' => $nextNo,
            'directions' => Direction::where('is_active', true)->orderBy('code')->get(),
            'divisions' => $dirId ? Division::where('direction_id', $dirId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'programs' => Program::where('is_active', true)->orderBy('code')->get(),
            'subPrograms' => $progId ? SubProgram::where('program_id', $progId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'activities' => $subProgId ? Activity::where('sub_program_id', $subProgId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'fundingSources' => FundingSource::where('is_active', true)->orderBy('code')->get(),
            'budgetCategories' => BudgetCategory::where('is_active', true)->orderBy('code')->get(),
            'rubrics' => $catId ? Rubric::where('budget_category_id', $catId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'subRubrics' => $rubId ? SubRubric::where('rubric_id', $rubId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'locations' => Location::where('is_active', true)->orderBy('code')->get(),
            'companies' => Company::where('status', 'active')->orderBy('name')->get(),
            'workflowStatuses' => $this->getWorkflowStatusOptions(),
            'procurementCategories' => $this->getProcurementCategoryOptions(),
            'statusProsesuOptions' => $this->getProcessStatusOptions(),
            'statusOptions' => ProcurementProcess::STATUS_OPTIONS,
            'projectLocations' => $this->getProjectLocationOptions(),
            'procurementStages' => $this->getProcurementStageOptions(),
            'advancePercentages' => ProcurementProcess::ADVANCE_PERCENTAGES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProcess($request);
        $this->validateCascadingRelations($validated);

        $user = $request->user();

        $process = DB::transaction(function () use ($validated, $user) {
            $nextNo = !empty($validated['no']) ? (int) $validated['no'] : (((int) ProcurementProcess::max('no')) + 1);
            $cat = !empty($validated['budget_category_id']) ? BudgetCategory::find($validated['budget_category_id']) : null;
            $company = !empty($validated['company_id']) ? Company::find($validated['company_id']) : null;

            $calc = $this->calculator->calculateFinancials(
                $validated['orcamento_original'] ?? 0,
                $validated['alteracao_orcamento'] ?? 0,
                $validated['gasta'] ?? null,
                $cat,
                $validated['categoria'] ?? null
            );

            $workflowStatus = $validated['workflow_status'] ?? 'Raskunhu';

            $process = ProcurementProcess::create([
                'no' => $nextNo,
                'data_registo_iha_sistema' => $validated['data_registo_iha_sistema'] ?? now()->toDateString(),
                'numero_cpv' => $validated['numero_cpv'] ?? null,
                'numero_pr' => $validated['numero_pr'] ?? null,
                'direction_id' => $validated['direction_id'] ?? null,
                'division_id' => $validated['division_id'] ?? null,
                'program_id' => $validated['program_id'] ?? null,
                'sub_program_id' => $validated['sub_program_id'] ?? null,
                'activity_id' => $validated['activity_id'] ?? null,
                'funding_source_id' => $validated['funding_source_id'] ?? null,
                'budget_category_id' => $validated['budget_category_id'] ?? null,
                'rubric_id' => $validated['rubric_id'] ?? null,
                'sub_rubric_id' => $validated['sub_rubric_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'tinan' => $validated['tinan'] ?? now()->year,
                'nome_projecto' => $validated['nome_projecto'] ?? null,
                'ponto_fokal' => $user->name,
                'numero_po' => $validated['numero_po'] ?? null,
                'lokalizasaun_projetu' => $validated['lokalizasaun_projetu'] ?? null,
                'prosesu_aprovisionamento' => $validated['prosesu_aprovisionamento'] ?? null,
                'company_id' => $company?->id,
                'vendor_name_snapshot' => $company?->name,
                'numero_telefone' => $validated['numero_telefone'] ?? $company?->phone,
                'data_pago' => $validated['data_pago'] ?? null,
                'categoria' => $validated['categoria'] ?? null,
                'observasaun' => $validated['observasaun'] ?? null,
                'status_prosesu' => $validated['status_prosesu'] ?? 'On going',
                'assinatura' => $calc['assinatura'],
                'nota_observasaun' => $validated['nota_observasaun'] ?? null,
                'status' => $validated['status'] ?? null,
                'workflow_status' => $workflowStatus,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            FinancialRecord::create([
                'procurement_process_id' => $process->id,
                'orcamento_original' => $calc['orcamento_original'],
                'alteracao_orcamento' => $calc['alteracao_orcamento'],
                'orcamento_contrato' => $calc['orcamento_contrato'],
                'gasta' => $calc['gasta'],
                'selu_ona_actual' => $calc['selu_ona_actual'],
                'balanco' => $calc['balanco'],
                'prosesu_ezekusaun' => $calc['prosesu_ezekusaun'],
                'klasifikasaun_desenpenho' => $calc['klasifikasaun_desenpenho'],
                'is_over_budget' => $calc['is_over_budget'],
                'recorded_by' => $user->id,
            ]);

            if ($calc['gasta'] !== null) {
                FinancialHistory::create([
                    'procurement_process_id' => $process->id,
                    'field_name' => 'gasta',
                    'previous_value' => null,
                    'new_value' => $calc['gasta'],
                    'note' => $validated['financial_note'] ?? 'Rejistu inisiál Gasta nian',
                    'changed_by' => $user->id,
                    'created_at' => now(),
                ]);
            }

            Advance::create([
                'procurement_process_id' => $process->id,
                'valor_pedidu_adiantamento' => $calc['valor_pedidu_adiantamento'],
                'data_pago_adiantamento' => $validated['data_pago_adiantamento'] ?? null,
                'porcento_adiantamento' => $validated['porcento_adiantamento'] ?? null,
                'updated_by' => $user->id,
            ]);

            Retention::create([
                'procurement_process_id' => $process->id,
                'valor_retensaun' => $calc['valor_retensaun'],
                'pagamento_ba_retensaun' => $validated['pagamento_ba_retensaun'] ?? null,
                'data_pago_retensaun' => $validated['data_pago_retensaun'] ?? null,
                'updated_by' => $user->id,
            ]);

            $start = !empty($validated['data_hahu_kontratu']) ? Carbon::parse($validated['data_hahu_kontratu']) : null;
            $end = !empty($validated['data_remata_kontratu']) ? Carbon::parse($validated['data_remata_kontratu']) : null;
            $daysMeta = $this->calculator->calculateContractDays($start, $end);

            Contract::create([
                'procurement_process_id' => $process->id,
                'contract_number' => $validated['contract_number'] ?? null,
                'data_hahu_kontratu' => $validated['data_hahu_kontratu'] ?? null,
                'data_remata_kontratu' => $validated['data_remata_kontratu'] ?? null,
                'total_loron_kontratu' => $daysMeta['days'],
                'total_loron_kontratu_label' => $daysMeta['label'],
                'alterasaun_data' => $validated['alterasaun_data'] ?? null,
                'updated_by' => $user->id,
            ]);

            ProcessStatusHistory::create([
                'procurement_process_id' => $process->id,
                'previous_status' => null,
                'new_status' => $workflowStatus,
                'justification' => 'Kriasaun inisiál prosesu aprovizionamentu nian',
                'changed_by' => $user->id,
                'created_at' => now(),
            ]);

            Approval::create([
                'procurement_process_id' => $process->id,
                'required_level' => $calc['assinatura'],
                'status' => 'pending',
                'notes' => 'Hein aprovasaun autorizadu',
            ]);

            $this->audit->log(
                'aprovisionamento',
                'create',
                "Kria prosesu NO {$process->no} ({$process->nome_projecto}).",
                $process,
                null,
                $process->toArray()
            );

            return $process;
        });

        return redirect()->route('processes.show', $process)
            ->with('success', "Prosesu NO {$process->no} rejista ho susesu.");
    }

    public function show(Request $request, ProcurementProcess $process): View
    {
        $this->authorizeView($request->user(), $process);

        $process->load([
            'direction', 'division', 'program', 'subProgram', 'activity',
            'fundingSource', 'budgetCategory', 'rubric', 'subRubric', 'location',
            'company', 'creator', 'updater', 'financialRecord',
            'financialHistories.user', 'advance', 'retention', 'contract',
            'contractDateChanges.user', 'statusHistories.user',
            'attachments.uploader', 'approvals.approver',
        ]);

        return view('processes.show', [
            'process' => $process,
            'countdown' => $this->calculator->calculateCountdown($process->contract?->data_remata_kontratu),
            'altCountdown' => $this->calculator->calculateCountdown($process->contract?->alterasaun_data),
            'documentTypes' => Attachment::DOCUMENT_TYPES,
            'workflowStatuses' => $this->getWorkflowStatusOptions(),
        ]);
    }

    public function edit(Request $request, ProcurementProcess $process): View
    {
        $this->authorizeEdit($request->user(), $process);

        $process->load(['financialRecord', 'advance', 'retention', 'contract', 'company']);

        $dirId = $request->old('direction_id', $process->direction_id);
        $progId = $request->old('program_id', $process->program_id);
        $subProgId = $request->old('sub_program_id', $process->sub_program_id);
        $catId = $request->old('budget_category_id', $process->budget_category_id);
        $rubId = $request->old('rubric_id', $process->rubric_id);

        return view('processes.edit', [
            'process' => $process,
            'directions' => Direction::where('is_active', true)->orderBy('code')->get(),
            'divisions' => $dirId ? Division::where('direction_id', $dirId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'programs' => Program::where('is_active', true)->orderBy('code')->get(),
            'subPrograms' => $progId ? SubProgram::where('program_id', $progId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'activities' => $subProgId ? Activity::where('sub_program_id', $subProgId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'fundingSources' => FundingSource::where('is_active', true)->orderBy('code')->get(),
            'budgetCategories' => BudgetCategory::where('is_active', true)->orderBy('code')->get(),
            'rubrics' => $catId ? Rubric::where('budget_category_id', $catId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'subRubrics' => $rubId ? SubRubric::where('rubric_id', $rubId)->where('is_active', true)->orderBy('code')->get() : collect(),
            'locations' => Location::where('is_active', true)->orderBy('code')->get(),
            'companies' => Company::where('status', 'active')->orderBy('name')->get(),
            'workflowStatuses' => $this->getWorkflowStatusOptions(),
            'procurementCategories' => $this->getProcurementCategoryOptions(),
            'statusProsesuOptions' => $this->getProcessStatusOptions(),
            'statusOptions' => ProcurementProcess::STATUS_OPTIONS,
            'projectLocations' => $this->getProjectLocationOptions(),
            'procurementStages' => $this->getProcurementStageOptions(),
            'advancePercentages' => ProcurementProcess::ADVANCE_PERCENTAGES,
        ]);
    }

    public function update(Request $request, ProcurementProcess $process): RedirectResponse
    {
        $this->authorizeEdit($request->user(), $process);

        $validated = $this->validateProcess($request, $process->id);
        $this->validateCascadingRelations($validated);

        $user = $request->user();

        DB::transaction(function () use ($validated, $process, $user) {
            $oldSnapshot = $process->load(['financialRecord', 'contract', 'advance', 'retention'])->toArray();

            $cat = !empty($validated['budget_category_id']) ? BudgetCategory::find($validated['budget_category_id']) : null;
            $company = !empty($validated['company_id']) ? Company::find($validated['company_id']) : null;

            $calc = $this->calculator->calculateFinancials(
                $validated['orcamento_original'] ?? 0,
                $validated['alteracao_orcamento'] ?? 0,
                $validated['gasta'] ?? null,
                $cat,
                $validated['categoria'] ?? null
            );

            $prevWorkflow = $process->workflow_status;
            $newWorkflow = $validated['workflow_status'] ?? $prevWorkflow;

            $process->update([
                'data_registo_iha_sistema' => $validated['data_registo_iha_sistema'] ?? $process->data_registo_iha_sistema,
                'numero_cpv' => $validated['numero_cpv'] ?? null,
                'numero_pr' => $validated['numero_pr'] ?? null,
                'direction_id' => $validated['direction_id'] ?? null,
                'division_id' => $validated['division_id'] ?? null,
                'program_id' => $validated['program_id'] ?? null,
                'sub_program_id' => $validated['sub_program_id'] ?? null,
                'activity_id' => $validated['activity_id'] ?? null,
                'funding_source_id' => $validated['funding_source_id'] ?? null,
                'budget_category_id' => $validated['budget_category_id'] ?? null,
                'rubric_id' => $validated['rubric_id'] ?? null,
                'sub_rubric_id' => $validated['sub_rubric_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'tinan' => $validated['tinan'] ?? $process->tinan,
                'nome_projecto' => $validated['nome_projecto'] ?? null,
                'ponto_fokal' => $process->ponto_fokal ?: $user->name,
                'numero_po' => $validated['numero_po'] ?? null,
                'lokalizasaun_projetu' => $validated['lokalizasaun_projetu'] ?? null,
                'prosesu_aprovisionamento' => $validated['prosesu_aprovisionamento'] ?? null,
                'company_id' => $company?->id,
                'vendor_name_snapshot' => $company?->name,
                'numero_telefone' => $validated['numero_telefone'] ?? $company?->phone,
                'data_pago' => $validated['data_pago'] ?? null,
                'categoria' => $validated['categoria'] ?? null,
                'observasaun' => $validated['observasaun'] ?? null,
                'status_prosesu' => $validated['status_prosesu'] ?? $process->status_prosesu,
                'assinatura' => $calc['assinatura'],
                'nota_observasaun' => $validated['nota_observasaun'] ?? null,
                'status' => $validated['status'] ?? $process->status,
                'workflow_status' => $newWorkflow,
                'updated_by' => $user->id,
            ]);

            $fin = $process->financialRecord;
            $prevOrig = $fin?->orcamento_original;
            $prevAlt = $fin?->alteracao_orcamento;
            $prevGasta = $fin?->gasta;

            $process->financialRecord()->updateOrCreate(
                ['procurement_process_id' => $process->id],
                [
                    'orcamento_original' => $calc['orcamento_original'],
                    'alteracao_orcamento' => $calc['alteracao_orcamento'],
                    'orcamento_contrato' => $calc['orcamento_contrato'],
                    'gasta' => $calc['gasta'],
                    'selu_ona_actual' => $calc['selu_ona_actual'],
                    'balanco' => $calc['balanco'],
                    'prosesu_ezekusaun' => $calc['prosesu_ezekusaun'],
                    'klasifikasaun_desenpenho' => $calc['klasifikasaun_desenpenho'],
                    'is_over_budget' => $calc['is_over_budget'],
                    'recorded_by' => $user->id,
                ]
            );

            // Preserve financial history for any financial value change
            foreach ([
                'orcamento_original' => [$prevOrig, $calc['orcamento_original']],
                'alteracao_orcamento' => [$prevAlt, $calc['alteracao_orcamento']],
                'gasta' => [$prevGasta, $calc['gasta']],
            ] as $field => [$oldVal, $newVal]) {
                if ((string) $oldVal !== (string) $newVal && ($oldVal !== null || $newVal !== null)) {
                    FinancialHistory::create([
                        'procurement_process_id' => $process->id,
                        'field_name' => $field,
                        'previous_value' => $oldVal,
                        'new_value' => $newVal,
                        'note' => $validated['financial_note'] ?? "Atualizasaun {$field}",
                        'changed_by' => $user->id,
                        'created_at' => now(),
                    ]);
                }
            }

            $process->advance()->updateOrCreate(
                ['procurement_process_id' => $process->id],
                [
                    'valor_pedidu_adiantamento' => $calc['valor_pedidu_adiantamento'],
                    'data_pago_adiantamento' => $validated['data_pago_adiantamento'] ?? null,
                    'porcento_adiantamento' => $validated['porcento_adiantamento'] ?? null,
                    'updated_by' => $user->id,
                ]
            );

            $process->retention()->updateOrCreate(
                ['procurement_process_id' => $process->id],
                [
                    'valor_retensaun' => $calc['valor_retensaun'],
                    'pagamento_ba_retensaun' => $validated['pagamento_ba_retensaun'] ?? null,
                    'data_pago_retensaun' => $validated['data_pago_retensaun'] ?? null,
                    'updated_by' => $user->id,
                ]
            );

            $contract = $process->contract;
            $oldStart = $contract?->data_hahu_kontratu?->format('Y-m-d');
            $oldEnd = $contract?->data_remata_kontratu?->format('Y-m-d');
            $oldAltDate = $contract?->alterasaun_data?->format('Y-m-d');

            $newStart = $validated['data_hahu_kontratu'] ?? null;
            $newEnd = $validated['data_remata_kontratu'] ?? null;
            $newAltDate = $validated['alterasaun_data'] ?? null;

            $daysMeta = $this->calculator->calculateContractDays(
                $newStart ? Carbon::parse($newStart) : null,
                $newEnd ? Carbon::parse($newEnd) : null
            );

            $contract = $process->contract()->updateOrCreate(
                ['procurement_process_id' => $process->id],
                [
                    'contract_number' => $validated['contract_number'] ?? $contract?->contract_number,
                    'data_hahu_kontratu' => $newStart,
                    'data_remata_kontratu' => $newEnd,
                    'total_loron_kontratu' => $daysMeta['days'],
                    'total_loron_kontratu_label' => $daysMeta['label'],
                    'alterasaun_data' => $newAltDate,
                    'updated_by' => $user->id,
                ]
            );

            foreach ([
                'data_hahu_kontratu' => [$oldStart, $newStart],
                'data_remata_kontratu' => [$oldEnd, $newEnd],
                'alterasaun_data' => [$oldAltDate, $newAltDate],
            ] as $field => [$prevDate, $currDate]) {
                if ($currDate && $prevDate !== $currDate) {
                    ContractDateChange::create([
                        'contract_id' => $contract->id,
                        'procurement_process_id' => $process->id,
                        'field_changed' => $field,
                        'previous_date' => $prevDate,
                        'new_date' => $currDate,
                        'reason' => $validated['date_change_reason'] ?? 'Atualizasaun data kontratu nian',
                        'changed_by' => $user->id,
                        'created_at' => now(),
                    ]);
                }
            }

            if ($prevWorkflow !== $newWorkflow) {
                ProcessStatusHistory::create([
                    'procurement_process_id' => $process->id,
                    'previous_status' => $prevWorkflow,
                    'new_status' => $newWorkflow,
                    'justification' => $validated['status_justification'] ?? 'Atualizasaun iha formuláriu',
                    'changed_by' => $user->id,
                    'created_at' => now(),
                ]);
            }

            // Update pending approval required level if signature level changed
            $pendingApproval = $process->approvals()->where('status', 'pending')->latest()->first();
            if ($pendingApproval) {
                $pendingApproval->update(['required_level' => $calc['assinatura']]);
            }

            $this->audit->log(
                'aprovisionamento',
                'edit',
                "Atualiza prosesu NO {$process->no} ({$process->nome_projecto}).",
                $process,
                $oldSnapshot,
                $process->fresh(['financialRecord', 'contract', 'advance', 'retention'])->toArray()
            );
        });

        return redirect()->route('processes.show', $process)
            ->with('success', "Prosesu NO {$process->no} atualiza ho susesu.");
    }

    public function changeStatus(Request $request, ProcurementProcess $process): RedirectResponse
    {
        $request->validate([
            'new_status' => ['required', Rule::in($this->getWorkflowStatusOptions()->all())],
            'justification' => ['required', 'string', 'max:1000'],
        ]);

        $prev = $process->workflow_status;
        $next = $request->input('new_status');

        $process->update([
            'workflow_status' => $next,
            'updated_by' => $request->user()->id,
        ]);

        ProcessStatusHistory::create([
            'procurement_process_id' => $process->id,
            'previous_status' => $prev,
            'new_status' => $next,
            'justification' => $request->input('justification'),
            'changed_by' => $request->user()->id,
            'created_at' => now(),
        ]);

        $this->audit->log('aprovisionamento', 'status_change', "Estadu prosesu NO {$process->no} muda husi '{$prev}' ba '{$next}'.", $process, ['workflow_status' => $prev], ['workflow_status' => $next]);

        return back()->with('success', "Estadu atualiza ba '{$next}'.");
    }

    public function approve(Request $request, ProcurementProcess $process): RedirectResponse
    {
        $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $decision = $request->input('decision');
        $user = $request->user();

        $approval = Approval::create([
            'procurement_process_id' => $process->id,
            'required_level' => $process->assinatura,
            'status' => $decision,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'notes' => $request->input('notes'),
        ]);

        $prevStatus = $process->workflow_status;
        $newStatus = $decision === 'approved' ? 'Aprovadu' : 'Iha Análize';

        $process->update([
            'status' => $decision === 'approved' ? 'APROVADO' : 'REJEITADU',
            'workflow_status' => $newStatus,
            'updated_by' => $user->id,
        ]);

        ProcessStatusHistory::create([
            'procurement_process_id' => $process->id,
            'previous_status' => $prevStatus,
            'new_status' => $newStatus,
            'justification' => ($decision === 'approved' ? 'Aprovasaun' : 'Rejeisaun') . ' rejista husi ' . $user->name . ($request->filled('notes') ? ': ' . $request->input('notes') : ''),
            'changed_by' => $user->id,
            'created_at' => now(),
        ]);

        $this->audit->log('aprovisionamento', 'approve', "Desizaun '{$decision}' iha prosesu NO {$process->no} (nivel {$process->assinatura}).", $approval, null, $approval->toArray());

        return back()->with('success', $decision === 'approved' ? 'Prosesu aprova no rejista ona.' : 'Prosesu haruka fila ba análize.');
    }

    public function cancel(Request $request, ProcurementProcess $process): RedirectResponse
    {
        $request->validate([
            'cancel_reason' => ['required', 'string', 'max:1000'],
        ]);

        $prev = $process->workflow_status;

        $process->update([
            'workflow_status' => 'Kanseladu',
            'is_archived' => true,
            'cancel_reason' => $request->input('cancel_reason'),
            'updated_by' => $request->user()->id,
        ]);

        ProcessStatusHistory::create([
            'procurement_process_id' => $process->id,
            'previous_status' => $prev,
            'new_status' => 'Kanseladu',
            'justification' => $request->input('cancel_reason'),
            'changed_by' => $request->user()->id,
            'created_at' => now(),
        ]);

        $this->audit->log('aprovisionamento', 'cancel', "Prosesu NO {$process->no} kansela/arkiva ho justifikasaun.", $process, ['workflow_status' => $prev], ['workflow_status' => 'Kanseladu', 'cancel_reason' => $request->input('cancel_reason')]);

        return back()->with('success', "Prosesu NO {$process->no} kansela/arkiva ho justifikasaun.");
    }

    public function destroy(Request $request, ProcurementProcess $process): RedirectResponse
    {
        if ($process->hasFinancialOrApprovalHistory()) {
            return back()->withErrors([
                'delete' => 'Labele hamoos definitivu prosesu ne\'ebé iha istória finanseira ka aprovasaun. Uza kanselamentu ho justifikasaun.',
            ]);
        }

        $snapshot = $process->toArray();
        $no = $process->no;
        $process->delete();

        $this->audit->log('aprovisionamento', 'delete', "Hamoos prosesu NO {$no} (laiha istória finanseira/aprovasaun).", null, $snapshot, null);

        return redirect()->route('processes.index')->with('success', "Prosesu NO {$no} hamoos ona.");
    }

    public function uploadAttachment(Request $request, ProcurementProcess $process): RedirectResponse
    {
        $request->validate([
            'document_type' => ['required', Rule::in(Attachment::DOCUMENT_TYPES)],
            'document' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,csv,jpg,jpeg,png'],
        ]);

        $file = $request->file('document');
        $path = $file->store("private/attachments/{$process->id}");

        $attachment = Attachment::create([
            'procurement_process_id' => $process->id,
            'document_type' => $request->input('document_type'),
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        $this->audit->log('aprovisionamento', 'attachment_upload', "Anexa dokumentu '{$attachment->original_name}' ({$attachment->document_type}) ba prosesu NO {$process->no}.", $attachment);

        return back()->with('success', 'Dokumentu anexa ho susesu.');
    }

    public function downloadAttachment(Request $request, Attachment $attachment): BinaryFileResponse
    {
        $this->authorizeView($request->user(), $attachment->procurementProcess);

        $fullPath = Storage::path($attachment->file_path);
        abort_unless(file_exists($fullPath), 404, 'Dokumentu la hetan.');

        return response()->download($fullPath, $attachment->original_name);
    }

    public function exportExcel(Request $request, ?string $scope = null): StreamedResponse
    {
        $processes = $this->buildFilteredQuery($request, $scope)->orderBy('no')->get();

        $this->audit->log('aprovisionamento', 'export', 'Esportasaun Excel ba prosesu ' . $processes->count() . '.');

        return $this->excelExport->exportProcesses($processes, 'Prosesu Aprovizionamentu', 'aprovizionamentu_' . now()->format('Ymd_His') . '.xlsx');
    }

    public function exportPdf(Request $request, ?string $scope = null)
    {
        $processes = $this->buildFilteredQuery($request, $scope)->orderBy('no')->get();

        $this->audit->log('aprovisionamento', 'export', 'Esportasaun PDF ba prosesu ' . $processes->count() . '.');

        $pdf = Pdf::loadView('reports.pdf.processes', [
            'processes' => $processes,
            'title' => 'Lista Prosesu Aprovizionamentu',
            'generatedAt' => now()->format('d/m/Y H:i'),
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('aprovizionamentu_' . now()->format('Ymd_His') . '.pdf');
    }

    public function printProcess(Request $request, ProcurementProcess $process)
    {
        $this->authorizeView($request->user(), $process);

        $process->load([
            'direction', 'division', 'program', 'subProgram', 'activity',
            'fundingSource', 'budgetCategory', 'rubric', 'subRubric', 'location',
            'company', 'financialRecord', 'advance', 'retention', 'contract',
            'approvals.approver', 'statusHistories.user',
        ]);

        $pdf = Pdf::loadView('processes.pdf', [
            'process' => $process,
            'countdown' => $this->calculator->calculateCountdown($process->contract?->data_remata_kontratu),
            'altCountdown' => $this->calculator->calculateCountdown($process->contract?->alterasaun_data),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("prosesu_no_{$process->no}.pdf");
    }

    private function buildFilteredQuery(Request $request, ?string $scope): Builder
    {
        $query = ProcurementProcess::query()
            ->with(['direction', 'division', 'budgetCategory', 'company', 'financialRecord', 'advance', 'retention', 'contract']);

        $user = $request->user();
        if ($user && $user->isUser()) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('created_by', $user->id);
                if ($user->direction_id) {
                    $q->orWhere('direction_id', $user->direction_id);
                }
            });
        }

        if ($scope === 'em-curso') {
            $query->whereNotIn('workflow_status', ['Konkluidu', 'Kanseladu', 'Raskunhu', 'Submete ona', 'Iha Análize', 'Iha Aprovasaun']);
        } elseif ($scope === 'concluidos') {
            $query->where('workflow_status', 'Konkluidu');
        } elseif ($scope === 'pendentes') {
            $query->whereIn('workflow_status', ['Raskunhu', 'Submete ona', 'Iha Análize', 'Iha Aprovasaun']);
        } elseif ($scope === 'cancelados') {
            $query->where('workflow_status', 'Kanseladu');
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function (Builder $q) use ($s) {
                $q->where('no', 'like', "%{$s}%")
                    ->orWhere('numero_cpv', 'like', "%{$s}%")
                    ->orWhere('numero_pr', 'like', "%{$s}%")
                    ->orWhere('numero_po', 'like', "%{$s}%")
                    ->orWhere('nome_projecto', 'like', "%{$s}%")
                    ->orWhere('vendor_name_snapshot', 'like', "%{$s}%");
            });
        }

        if ($request->filled('direction_id')) {
            $query->where('direction_id', $request->integer('direction_id'));
        }
        if ($request->filled('budget_category_id')) {
            $query->where('budget_category_id', $request->integer('budget_category_id'));
        }
        if ($request->filled('workflow_status')) {
            $query->where('workflow_status', $request->input('workflow_status'));
        }
        if ($request->filled('tinan')) {
            $query->where('tinan', $request->integer('tinan'));
        }

        return $query;
    }

    private function validateProcess(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'no' => ['nullable', 'integer', 'min:1', Rule::unique('procurement_processes', 'no')->ignore($ignoreId)],
            'data_registo_iha_sistema' => ['required', 'date'],
            'numero_cpv' => ['nullable', 'string', 'max:100'],
            'numero_pr' => ['nullable', 'string', 'max:100'],
            'direction_id' => ['nullable', 'exists:directions,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'sub_program_id' => ['nullable', 'exists:sub_programs,id'],
            'activity_id' => ['nullable', 'exists:activities,id'],
            'funding_source_id' => ['nullable', 'exists:funding_sources,id'],
            'budget_category_id' => ['nullable', 'exists:budget_categories,id'],
            'rubric_id' => ['nullable', 'exists:rubrics,id'],
            'sub_rubric_id' => ['nullable', 'exists:sub_rubrics,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'orcamento_original' => ['required', 'numeric', 'min:0'],
            'alteracao_orcamento' => ['nullable', 'numeric'],
            'gasta' => ['nullable', 'numeric', 'min:0'],
            'financial_note' => ['nullable', 'string', 'max:500'],
            'data_pago_adiantamento' => ['nullable', 'date'],
            'porcento_adiantamento' => ['nullable', Rule::in([25, 50, 75, 100, '25', '50', '75', '100'])],
            'pagamento_ba_retensaun' => ['nullable', 'string', 'max:30'],
            'data_pago_retensaun' => ['nullable', 'date'],
            'tinan' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'contract_number' => ['nullable', 'string', 'max:120'],
            'data_hahu_kontratu' => ['nullable', 'date'],
            'data_remata_kontratu' => ['nullable', 'date', 'after_or_equal:data_hahu_kontratu'],
            'alterasaun_data' => ['nullable', 'date'],
            'date_change_reason' => ['nullable', 'string', 'max:500'],
            'nome_projecto' => ['required', 'string', 'max:500'],
            'ponto_fokal' => ['nullable', 'string', 'max:150'],
            'numero_po' => ['nullable', 'string', 'max:120'],
            'lokalizasaun_projetu' => ['nullable', 'string', 'max:150'],
            'prosesu_aprovisionamento' => ['nullable', 'string', 'max:120'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'numero_telefone' => ['nullable', 'string', 'max:100'],
            'data_pago' => ['nullable', 'date'],
            'categoria' => ['nullable', 'string', 'max:120'],
            'observasaun' => ['nullable', 'string', 'max:2000'],
            'status_prosesu' => ['nullable', 'string', 'max:100'],
            'nota_observasaun' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'max:100'],
            'workflow_status' => ['nullable', Rule::in($this->getWorkflowStatusOptions()->all())],
            'status_justification' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function validateCascadingRelations(array $data): void
    {
        if (!empty($data['division_id'])) {
            $div = Division::find($data['division_id']);
            if ($div && !empty($data['direction_id']) && $div->direction_id !== (int) $data['direction_id']) {
                throw ValidationException::withMessages(['division_id' => 'Divizaun ne\'ebé hili la pertense ba Diresaun ne\'ebé hili.']);
            }
        }

        if (!empty($data['sub_program_id'])) {
            $sub = SubProgram::find($data['sub_program_id']);
            if ($sub && !empty($data['program_id']) && $sub->program_id !== (int) $data['program_id']) {
                throw ValidationException::withMessages(['sub_program_id' => 'Sub Programa ne\'ebé hili la pertense ba Programa ne\'ebé hili.']);
            }
        }

        if (!empty($data['activity_id'])) {
            $act = Activity::find($data['activity_id']);
            if ($act && !empty($data['sub_program_id']) && $act->sub_program_id !== (int) $data['sub_program_id']) {
                throw ValidationException::withMessages(['activity_id' => 'Atividade ne\'ebé hili la pertense ba Sub Programa ne\'ebé hili.']);
            }
        }

        if (!empty($data['rubric_id'])) {
            $rub = Rubric::find($data['rubric_id']);
            if ($rub && !empty($data['budget_category_id']) && $rub->budget_category_id !== (int) $data['budget_category_id']) {
                throw ValidationException::withMessages(['rubric_id' => 'Rubrika ne\'ebé hili la pertense ba Kategoria Orsamentu ne\'ebé hili.']);
            }
        }

        if (!empty($data['sub_rubric_id'])) {
            $subRub = SubRubric::find($data['sub_rubric_id']);
            if ($subRub && !empty($data['rubric_id']) && $subRub->rubric_id !== (int) $data['rubric_id']) {
                throw ValidationException::withMessages(['sub_rubric_id' => 'Sub Rubrika ne\'ebé hili la pertense ba Rubrika ne\'ebé hili.']);
            }
        }
    }

    private function authorizeView($user, ProcurementProcess $process): void
    {
        if ($user->isUser()) {
            $allowed = $process->created_by === $user->id
                || ($user->direction_id && $process->direction_id === $user->direction_id);
            abort_unless($allowed, 403, 'Laiha autorizasaun atu konsulta prosesu ida-ne\'e.');
        }
    }

    private function authorizeEdit($user, ProcurementProcess $process): void
    {
        if ($user->isUser()) {
            abort_unless($process->created_by === $user->id, 403, 'Uzuáriu sira bele edita de\'it sira-nia rejistu rasik.');
        }
    }

    private function getProjectLocationOptions()
    {
        $base = ProjectLocation::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        $existing = ProcurementProcess::whereNotNull('lokalizasaun_projetu')
            ->where('lokalizasaun_projetu', '!=', '')
            ->distinct()
            ->pluck('lokalizasaun_projetu');

        return $base->merge($existing)->unique()->values();
    }

    private function getProcurementStageOptions()
    {
        $base = ProcurementStage::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        $existing = ProcurementProcess::whereNotNull('prosesu_aprovisionamento')
            ->where('prosesu_aprovisionamento', '!=', '')
            ->distinct()
            ->pluck('prosesu_aprovisionamento');

        return $base->merge($existing)->unique()->values();
    }

    private function getProcurementCategoryOptions()
    {
        $base = ProcurementCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        if ($base->isEmpty()) {
            $base = collect(ProcurementProcess::PROCUREMENT_CATEGORIES);
        }
        $existing = ProcurementProcess::whereNotNull('categoria')
            ->where('categoria', '!=', '')
            ->distinct()
            ->pluck('categoria');

        return $base->merge($existing)->unique()->values();
    }

    private function getProcessStatusOptions()
    {
        $base = ProcessStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        if ($base->isEmpty()) {
            $base = collect(ProcurementProcess::STATUS_PROSESU_OPTIONS);
        }
        $existing = ProcurementProcess::whereNotNull('status_prosesu')
            ->where('status_prosesu', '!=', '')
            ->distinct()
            ->pluck('status_prosesu');

        return $base->merge($existing)->unique()->values();
    }

    private function getWorkflowStatusOptions()
    {
        $base = WorkflowStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        if ($base->isEmpty()) {
            $base = collect(ProcurementProcess::WORKFLOW_STATUSES);
        }
        $existing = ProcurementProcess::whereNotNull('workflow_status')
            ->where('workflow_status', '!=', '')
            ->distinct()
            ->pluck('workflow_status');

        return $base->merge($existing)->unique()->values();
    }
}

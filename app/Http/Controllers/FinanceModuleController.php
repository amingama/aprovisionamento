<?php

namespace App\Http\Controllers;

use App\Models\ProcurementProcess;
use App\Services\FinancialCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceModuleController extends Controller
{
    public function __construct(private readonly FinancialCalculatorService $calculator) {}

    public function budgetExecution(Request $request, ?string $section = null): View
    {
        $query = ProcurementProcess::query()
            ->with(['direction', 'budgetCategory', 'financialRecord'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->input('search');
                $q->where('nome_projecto', 'like', "%{$s}%")
                    ->orWhere('numero_cpv', 'like', "%{$s}%")
                    ->orWhere('no', 'like', "%{$s}%");
            });

        $this->scopeForUser($query, $request);

        $processes = $query->orderByDesc('no')->paginate(20)->withQueryString();

        $sectionTitle = match ($section) {
            'original' => 'Orsamentu Orijenál (Koluna L)',
            'alteracao' => 'Alterasaun Orsamentu (+/- Orsamentu - Koluna M)',
            'contrato' => 'Orsamentu Kontratu (Koluna N)',
            'gasta' => 'Gasta (Koluna O)',
            'selu-ona' => 'Selu Ona (Actual - Koluna P)',
            'balanco' => 'Balansu no Ezekusaun (Koluna Q, R, S)',
            default => 'Orsamentu no Ezekusaun Finanseira',
        };

        return view('modules.budget', [
            'processes' => $processes,
            'section' => $section,
            'sectionTitle' => $sectionTitle,
        ]);
    }

    public function contracts(Request $request, ?string $section = null): View
    {
        $query = ProcurementProcess::query()
            ->with(['direction', 'company', 'contract', 'contractDateChanges', 'financialRecord'])
            ->whereHas('contract')
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->input('search');
                $q->where('nome_projecto', 'like', "%{$s}%")
                    ->orWhere('numero_cpv', 'like', "%{$s}%")
                    ->orWhere('no', 'like', "%{$s}%");
            });

        $this->scopeForUser($query, $request);

        $processes = $query->orderByDesc('no')->paginate(20)->withQueryString();

        $sectionTitle = match ($section) {
            'inicio' => 'Kontratu - Data Hahú (Koluna AA)',
            'termino' => 'Kontratu - Data Remata (Koluna AB)',
            'contagem' => 'Kontratu - Kontajen Regresiva (Koluna AD & AF)',
            'alteracao' => 'Kontratu - Alterasaun Data (Koluna AE)',
            default => 'Kontratu - Dadus Kontratu nian',
        };

        return view('modules.contracts', [
            'processes' => $processes,
            'section' => $section,
            'sectionTitle' => $sectionTitle,
            'calculator' => $this->calculator,
        ]);
    }

    public function advances(Request $request, ?string $section = null): View
    {
        $query = ProcurementProcess::query()
            ->with(['direction', 'budgetCategory', 'financialRecord', 'advance'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->input('search');
                $q->where('nome_projecto', 'like', "%{$s}%")
                    ->orWhere('numero_cpv', 'like', "%{$s}%")
                    ->orWhere('no', 'like', "%{$s}%");
            });

        $this->scopeForUser($query, $request);

        $processes = $query->orderByDesc('no')->paginate(20)->withQueryString();

        $sectionTitle = match ($section) {
            'valor' => 'Adiantamentu - Valor Pedidu (Koluna T)',
            'data' => 'Adiantamentu - Data Pagamentu (Koluna U)',
            'percentagem' => 'Adiantamentu - Porsentajen Adiantamentu (Koluna V)',
            default => 'Jestaun Adiantamentu',
        };

        return view('modules.advances', [
            'processes' => $processes,
            'section' => $section,
            'sectionTitle' => $sectionTitle,
        ]);
    }

    public function retentions(Request $request, ?string $section = null): View
    {
        $query = ProcurementProcess::query()
            ->with(['direction', 'budgetCategory', 'financialRecord', 'retention'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->input('search');
                $q->where('nome_projecto', 'like', "%{$s}%")
                    ->orWhere('numero_cpv', 'like', "%{$s}%")
                    ->orWhere('no', 'like', "%{$s}%");
            });

        $this->scopeForUser($query, $request);

        $processes = $query->orderByDesc('no')->paginate(20)->withQueryString();

        $sectionTitle = match ($section) {
            'valor' => 'Retensaun - Valor Retensaun (Koluna W)',
            'pagamento' => 'Retensaun - Pagamentu Retensaun (Koluna X & Y)',
            default => 'Jestaun Retensaun',
        };

        return view('modules.retentions', [
            'processes' => $processes,
            'section' => $section,
            'sectionTitle' => $sectionTitle,
        ]);
    }

    private function scopeForUser($query, Request $request): void
    {
        $user = $request->user();
        if ($user && $user->isUser()) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id);
                if ($user->direction_id) {
                    $q->orWhere('direction_id', $user->direction_id);
                }
            });
        }
    }
}

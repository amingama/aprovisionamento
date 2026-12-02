<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $query = Company::query()->withCount('procurementProcesses');

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('address', 'like', "%{$s}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $companies = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('companies.index', compact('companies'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:companies,name'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'nuit' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $company = Company::create($validated);

        $this->audit->log('fornecedores', 'create', "Kria fornesedór '{$company->name}'.", $company, null, $company->toArray());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Fornesedór rejista ho susesu.',
                'company' => $company,
            ], 201);
        }

        return back()->with('success', "Fornesedór '{$company->name}' kria ho susesu.");
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($company->id)],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'nuit' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $company->toArray();
        $company->update($validated);

        $this->audit->log('fornecedores', 'edit', "Atualiza fornesedór '{$company->name}'.", $company, $old, $company->toArray());

        return back()->with('success', "Fornesedór '{$company->name}' atualiza ona.");
    }

    public function destroy(Company $company): RedirectResponse
    {
        if ($company->procurementProcesses()->exists()) {
            $company->update(['status' => 'inactive']);
            $this->audit->log('fornecedores', 'deactivate', "Dezativa fornesedór '{$company->name}' (asosiadu ho prosesu).", $company);
            return back()->with('success', "Fornesedór '{$company->name}' iha ligasaun ho prosesu sira no dezativa ona iha fatin atu hamoos.");
        }

        $old = $company->toArray();
        $company->delete();
        $this->audit->log('fornecedores', 'delete', "Hamoos fornesedór '{$old['name']}'.", null, $old, null);

        return back()->with('success', 'Fornesedór hamoos ona.');
    }
}

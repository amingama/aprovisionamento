<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\BudgetCategory;
use App\Models\Company;
use App\Models\Direction;
use App\Models\Division;
use App\Models\FundingSource;
use App\Models\Location;
use App\Models\Program;
use App\Models\Rubric;
use App\Models\SubProgram;
use App\Models\SubRubric;
use App\Services\AuditService;
use App\Services\ExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public const ENTITIES = [
        'directions' => ['label' => 'DIRESAUN', 'model' => Direction::class, 'parent' => null],
        'divisions' => ['label' => 'DIVIZAUN', 'model' => Division::class, 'parent' => 'direction_id'],
        'programs' => ['label' => 'PGORRAMA', 'model' => Program::class, 'parent' => null],
        'sub_programs' => ['label' => 'SUB PROGRAMA', 'model' => SubProgram::class, 'parent' => 'program_id'],
        'activities' => ['label' => 'ATIVIDADE', 'model' => Activity::class, 'parent' => 'sub_program_id'],
        'funding_sources' => ['label' => 'FONTES', 'model' => FundingSource::class, 'parent' => null],
        'budget_categories' => ['label' => 'CATEGORIA', 'model' => BudgetCategory::class, 'parent' => null],
        'rubrics' => ['label' => 'RUBRICA', 'model' => Rubric::class, 'parent' => 'budget_category_id'],
        'sub_rubrics' => ['label' => 'SUB_RUBRICA', 'model' => SubRubric::class, 'parent' => 'rubric_id'],
        'locations' => ['label' => 'Lokalizasaun', 'model' => Location::class, 'parent' => null],
        'companies' => ['label' => 'COMPANHIA', 'model' => Company::class, 'parent' => null],
    ];

    public function __construct(
        private readonly AuditService $audit,
        private readonly ExcelImportService $importer
    ) {}

    public function index(Request $request, string $entity = 'directions'): View
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);

        $meta = self::ENTITIES[$entity];
        $modelClass = $meta['model'];

        $query = $modelClass::query()->withCount('procurementProcesses');

        if ($entity === 'divisions') {
            $query->with('direction');
        } elseif ($entity === 'sub_programs') {
            $query->with('program');
        } elseif ($entity === 'activities') {
            $query->with('subProgram.program');
        } elseif ($entity === 'rubrics') {
            $query->with('budgetCategory');
        } elseif ($entity === 'sub_rubrics') {
            $query->with('rubric.budgetCategory');
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s, $entity) {
                $q->where('name', 'like', "%{$s}%");
                if ($entity !== 'companies') {
                    $q->orWhere('code', 'like', "%{$s}%")
                        ->orWhere('full_label', 'like', "%{$s}%");
                }
            });
        }

        $orderCol = $entity === 'companies' ? 'name' : 'code';
        $items = $query->orderBy($orderCol)->paginate(20)->withQueryString();

        return view('master_data.index', [
            'entities' => self::ENTITIES,
            'currentEntity' => $entity,
            'currentMeta' => $meta,
            'items' => $items,
            'parents' => $this->getParentOptions($entity),
            'importPreview' => session('master_data_import_preview'),
        ]);
    }

    public function store(Request $request, string $entity): RedirectResponse
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);

        $modelClass = self::ENTITIES[$entity]['model'];
        $parentField = self::ENTITIES[$entity]['parent'];

        if ($entity === 'companies') {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255', 'unique:companies,name'],
                'phone' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:1000'],
                'status' => ['required', Rule::in(['active', 'inactive'])],
            ]);
            $record = Company::create($data);
        } else {
            $table = (new $modelClass())->getTable();
            $rules = [
                'code' => ['required', 'string', 'max:50', Rule::unique($table, 'code')],
                'name' => ['required', 'string', 'max:500'],
                'name_en' => ['nullable', 'string', 'max:255'],
                'is_active' => ['nullable', 'boolean'],
            ];
            if ($parentField) {
                $rules[$parentField] = ['required', 'integer'];
            }
            $data = $request->validate($rules);
            $data['full_label'] = mb_substr(trim($data['code']) . ': ' . trim($data['name']), 0, 500);
            if (in_array($entity, ['budget_categories', 'rubrics', 'sub_rubrics'], true)) {
                $nameEn = $data['name_en'] ?? $data['name'];
                $data['name_en'] = $nameEn;
                $data['full_label_en'] = mb_substr(trim($data['code']) . ': ' . trim($nameEn), 0, 320);
            }
            $data['is_active'] = $request->boolean('is_active', true);

            $record = $modelClass::create($data);
        }

        $this->audit->log('master_data', 'create', "Kria rejistu iha {$entity}.", $record, null, $record->toArray());

        return back()->with('success', 'Rejistu Master Data aumenta ho susesu.');
    }

    public function update(Request $request, string $entity, int $id): RedirectResponse
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);

        $modelClass = self::ENTITIES[$entity]['model'];
        $record = $modelClass::findOrFail($id);
        $old = $record->toArray();

        if ($entity === 'companies') {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($id)],
                'phone' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:1000'],
                'status' => ['required', Rule::in(['active', 'inactive'])],
            ]);
        } else {
            $table = (new $modelClass())->getTable();
            $parentField = self::ENTITIES[$entity]['parent'];
            $rules = [
                'code' => ['required', 'string', 'max:50', Rule::unique($table, 'code')->ignore($id)],
                'name' => ['required', 'string', 'max:500'],
                'name_en' => ['nullable', 'string', 'max:255'],
                'is_active' => ['nullable', 'boolean'],
            ];
            if ($parentField) {
                $rules[$parentField] = ['required', 'integer'];
            }
            $data = $request->validate($rules);
            $data['full_label'] = mb_substr(trim($data['code']) . ': ' . trim($data['name']), 0, 500);
            if (in_array($entity, ['budget_categories', 'rubrics', 'sub_rubrics'], true)) {
                $nameEn = $data['name_en'] ?? $data['name'];
                $data['name_en'] = $nameEn;
                $data['full_label_en'] = mb_substr(trim($data['code']) . ': ' . trim($nameEn), 0, 320);
            }
            $data['is_active'] = $request->boolean('is_active', true);
        }

        $record->update($data);
        $this->audit->log('master_data', 'edit', "Atualiza rejistu #{$id} iha {$entity}.", $record, $old, $record->toArray());

        return back()->with('success', 'Rejistu atualiza ho susesu.');
    }

    public function destroy(string $entity, int $id): RedirectResponse
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);

        $modelClass = self::ENTITIES[$entity]['model'];
        $record = $modelClass::findOrFail($id);

        $inUse = $record->procurementProcesses()->exists() || $this->hasChildren($entity, $record);

        if ($inUse) {
            if ($entity === 'companies') {
                $record->update(['status' => 'inactive']);
            } else {
                $record->update(['is_active' => false]);
            }
            $this->audit->log('master_data', 'deactivate', "Dezativa rejistu #{$id} iha {$entity} (uza hela).", $record);
            return back()->with('success', 'Rejistu ida-ne\'e iha ligasaun ho prosesu ka rejistu oan sira no dezativa ona iha fatin atu hamoos.');
        }

        $old = $record->toArray();
        $record->delete();
        $this->audit->log('master_data', 'delete', "Hamoos rejistu #{$id} iha {$entity}.", null, $old, null);

        return back()->with('success', 'Rejistu hamoos ho susesu.');
    }

    public function previewImport(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
            'target_entity' => ['nullable', 'string'],
        ]);

        $path = $request->file('file')->store('imports');
        $fullPath = Storage::path($path);

        $preview = $this->importer->previewMasterData($fullPath, $request->input('target_entity'));
        $preview['file_path'] = $path;

        return back()->with('master_data_import_preview', $preview);
    }

    public function confirmImport(Request $request): RedirectResponse
    {
        $preview = session('master_data_import_preview');
        if (!$preview || empty($preview['entities'])) {
            return back()->withErrors(['import' => 'Pré-vizualizasaun liu ona tempu. Karrega fali dokumentu.']);
        }

        if (!empty($preview['contains_mdrhc_sample']) && !$request->boolean('confirm_official')) {
            return back()
                ->with('master_data_import_preview', $preview)
                ->withErrors(['confirm_official' => 'Dokumentu ida-ne\'e iha dadus ezemplu MDRHC nian. Konfirma esplisitamente molok rai ba Master Data.']);
        }

        $summary = $this->importer->commitMasterData($preview['entities']);

        return back()->with('success', "Master Data importa ona: rejistu {$summary['created']} kria foun no {$summary['updated']} atualiza.");
    }

    private function getParentOptions(string $entity)
    {
        return match ($entity) {
            'divisions' => Direction::orderBy('code')->get(),
            'sub_programs' => Program::orderBy('code')->get(),
            'activities' => SubProgram::with('program')->orderBy('code')->get(),
            'rubrics' => BudgetCategory::orderBy('code')->get(),
            'sub_rubrics' => Rubric::with('budgetCategory')->orderBy('code')->get(),
            default => collect(),
        };
    }

    private function hasChildren(string $entity, $record): bool
    {
        return match ($entity) {
            'directions' => $record->divisions()->exists(),
            'programs' => $record->subPrograms()->exists(),
            'sub_programs' => $record->activities()->exists(),
            'budget_categories' => $record->rubrics()->exists(),
            'rubrics' => $record->subRubrics()->exists(),
            default => false,
        };
    }
}

<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Advance;
use App\Models\Approval;
use App\Models\BudgetCategory;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Direction;
use App\Models\Division;
use App\Models\FinancialHistory;
use App\Models\FinancialRecord;
use App\Models\FundingSource;
use App\Models\Location;
use App\Models\ProcessStatusHistory;
use App\Models\ProcurementProcess;
use App\Models\Program;
use App\Models\Retention;
use App\Models\Rubric;
use App\Models\SubProgram;
use App\Models\SubRubric;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ExcelImportService
{
    public function __construct(
        private readonly FinancialCalculatorService $calculator,
        private readonly AuditService $audit
    ) {}

    /**
     * Parse and validate Master Data sheets from an Excel (.xlsx) or CSV file.
     *
     * @return array{
     *   contains_mdrhc_sample: bool,
     *   sheets_found: array<int, string>,
     *   entities: array<string, array{rows: array<int, array>, errors: array<int, string>, duplicates: int, valid_count: int}>
     * }
     */
    public function previewMasterData(string $filePath, ?string $targetEntity = null): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if (method_exists($reader, 'listWorksheetNames') && method_exists($reader, 'setLoadSheetsOnly')) {
            $available = $reader->listWorksheetNames($filePath);
            $wanted = array_values(array_intersect($available, [
                'DIRESAUN', 'DIVIZAUN', 'Cas_Diresaun', 'Cas_Programa', 'FONTES',
                'Lokalizasaun', 'Ingles', 'Cas_Kategoria', 'COMPANHIA',
            ]));
            if (!empty($wanted)) {
                $reader->setLoadSheetsOnly($wanted);
            }
        }
        $spreadsheet = $reader->load($filePath);
        $sheetNames = $spreadsheet->getSheetNames();
        $containsMdrhc = false;
        $entities = [];

        $initEntity = fn () => ['rows' => [], 'errors' => [], 'duplicates' => 0, 'valid_count' => 0];

        // Single-sheet CSV/Excel targeting a specific entity
        if ($targetEntity && count($sheetNames) === 1) {
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
            $entities[$targetEntity] = $this->parseSingleMasterEntity($targetEntity, $rows, $containsMdrhc);
            return [
                'contains_mdrhc_sample' => $containsMdrhc,
                'sheets_found' => $sheetNames,
                'entities' => $entities,
            ];
        }

        // Multi-sheet Aprovisonamento.xlsx format
        if (in_array('DIRESAUN', $sheetNames, true) || in_array('Cas_Diresaun', $sheetNames, true)) {
            $dirData = $initEntity();
            $divData = $initEntity();
            $seenDirs = [];
            $seenDivs = [];

            if (in_array('DIRESAUN', $sheetNames, true)) {
                $rows = $spreadsheet->getSheetByName('DIRESAUN')->toArray(null, true, true, false);
                foreach ($rows as $idx => $row) {
                    $val = trim((string) ($row[0] ?? ''));
                    if ($val === '' || in_array(strtoupper($val), ['COLUMN1', 'DIRESAUN'], true)) {
                        continue;
                    }
                    [$code, $name] = $this->splitCodeAndName($val);
                    if (str_contains(strtolower($val), 'desenvolvimento rural')) {
                        $containsMdrhc = true;
                    }
                    if ($code === '') {
                        $dirData['errors'][] = "DIRESAUN liña " . ($idx + 1) . ": kódigu laiha iha '{$val}'.";
                        continue;
                    }
                    if (isset($seenDirs[$code])) {
                        $dirData['duplicates']++;
                        continue;
                    }
                    $seenDirs[$code] = true;
                    $dirData['rows'][] = ['code' => $code, 'name' => $name, 'full_label' => $val];
                    $dirData['valid_count']++;
                }
            }

            if (in_array('Cas_Diresaun', $sheetNames, true)) {
                $rows = $spreadsheet->getSheetByName('Cas_Diresaun')->toArray(null, true, true, false);
                $headerRow = $rows[0] ?? [];
                // Columns A..G map parent DIRESAUN header -> child DIVIZAUN rows
                for ($c = 0; $c < min(count($headerRow), 10); $c++) {
                    $parentLabel = trim((string) ($headerRow[$c] ?? ''));
                    if ($parentLabel === '' || str_starts_with($parentLabel, 'Column') || str_starts_with($parentLabel, '#')) {
                        continue;
                    }
                    [$pCode, $pName] = $this->splitCodeAndName($parentLabel);
                    if ($pCode === '') {
                        continue;
                    }
                    if (!isset($seenDirs[$pCode])) {
                        $seenDirs[$pCode] = true;
                        $dirData['rows'][] = ['code' => $pCode, 'name' => $pName, 'full_label' => $parentLabel];
                        $dirData['valid_count']++;
                    }
                    for ($r = 1; $r < count($rows); $r++) {
                        $childVal = trim((string) ($rows[$r][$c] ?? ''));
                        if ($childVal === '' || str_starts_with($childVal, '#')) {
                            continue;
                        }
                        [$cCode, $cName] = $this->splitCodeAndName($childVal);
                        if ($cCode === '') {
                            $divData['errors'][] = "Cas_Diresaun liña " . ($r + 1) . ": kódigu inválidu '{$childVal}'.";
                            continue;
                        }
                        if (isset($seenDivs[$cCode])) {
                            $divData['duplicates']++;
                            continue;
                        }
                        $seenDivs[$cCode] = true;
                        $divData['rows'][] = [
                            'direction_code' => $pCode,
                            'code' => $cCode,
                            'name' => $cName,
                            'full_label' => $childVal,
                        ];
                        $divData['valid_count']++;
                    }
                }
            }

            if (in_array('DIVIZAUN', $sheetNames, true)) {
                $rows = $spreadsheet->getSheetByName('DIVIZAUN')->toArray(null, true, true, false);
                foreach ($rows as $row) {
                    $val = trim((string) ($row[0] ?? ''));
                    if ($val === '' || in_array(strtoupper($val), ['COLUMN1', 'DIVIZAUN', 'DIVIZASAUN'], true)) {
                        continue;
                    }
                    [$cCode, $cName] = $this->splitCodeAndName($val);
                    if ($cCode === '' || isset($seenDivs[$cCode])) {
                        continue;
                    }
                    $matchedDirCode = null;
                    foreach (array_keys($seenDirs) as $dCode) {
                        if (str_starts_with($cCode, (string) $dCode)) {
                            $matchedDirCode = (string) $dCode;
                            break;
                        }
                    }
                    if ($matchedDirCode) {
                        $seenDivs[$cCode] = true;
                        $divData['rows'][] = [
                            'direction_code' => $matchedDirCode,
                            'code' => $cCode,
                            'name' => $cName,
                            'full_label' => $val,
                        ];
                        $divData['valid_count']++;
                    }
                }
            }

            $entities['directions'] = $dirData;
            $entities['divisions'] = $divData;
        }

        if (in_array('Cas_Programa', $sheetNames, true)) {
            $progData = $initEntity();
            $subData = $initEntity();
            $actData = $initEntity();
            $seenP = [];
            $seenS = [];
            $seenA = [];

            $rows = $spreadsheet->getSheetByName('Cas_Programa')->toArray(null, true, true, false);
            foreach ($rows as $idx => $row) {
                if ($idx === 0) {
                    continue;
                }
                $pVal = trim((string) ($row[0] ?? ''));
                $sVal = trim((string) ($row[1] ?? ''));
                $aVal = trim((string) ($row[2] ?? ''));
                if ($pVal === '' && $sVal === '' && $aVal === '') {
                    continue;
                }
                if (str_contains(strtolower($aVal), 'mdrhc') || str_contains(strtolower($aVal), 'rural')) {
                    $containsMdrhc = true;
                }
                if ($pVal !== '') {
                    [$pCode, $pName] = $this->splitCodeAndName($pVal);
                    if ($pCode !== '' && !isset($seenP[$pCode])) {
                        $seenP[$pCode] = true;
                        $progData['rows'][] = ['code' => $pCode, 'name' => $pName, 'full_label' => $pVal];
                        $progData['valid_count']++;
                    }
                }
                if ($sVal !== '' && $pVal !== '') {
                    [$pCode] = $this->splitCodeAndName($pVal);
                    [$sCode, $sName] = $this->splitCodeAndName($sVal);
                    if ($sCode !== '' && !isset($seenS[$sCode])) {
                        $seenS[$sCode] = true;
                        $subData['rows'][] = ['program_code' => $pCode, 'code' => $sCode, 'name' => $sName, 'full_label' => $sVal];
                        $subData['valid_count']++;
                    }
                }
                if ($aVal !== '' && $sVal !== '') {
                    [$sCode] = $this->splitCodeAndName($sVal);
                    [$aCode, $aName] = $this->splitCodeAndName($aVal);
                    if ($aCode !== '' && !isset($seenA[$aCode])) {
                        $seenA[$aCode] = true;
                        $actData['rows'][] = ['sub_program_code' => $sCode, 'code' => $aCode, 'name' => $aName, 'full_label' => $aVal];
                        $actData['valid_count']++;
                    }
                }
            }

            $entities['programs'] = $progData;
            $entities['sub_programs'] = $subData;
            $entities['activities'] = $actData;
        }

        if (in_array('FONTES', $sheetNames, true)) {
            $entities['funding_sources'] = $this->parseSingleMasterEntity(
                'funding_sources',
                $spreadsheet->getSheetByName('FONTES')->toArray(null, true, true, false),
                $containsMdrhc
            );
        }

        if (in_array('Lokalizasaun', $sheetNames, true)) {
            $entities['locations'] = $this->parseSingleMasterEntity(
                'locations',
                $spreadsheet->getSheetByName('Lokalizasaun')->toArray(null, true, true, false),
                $containsMdrhc
            );
        }

        if (in_array('Ingles', $sheetNames, true) || in_array('Cas_Kategoria', $sheetNames, true)) {
            $catData = $initEntity();
            $rubData = $initEntity();
            $subRubData = $initEntity();
            $seenC = [];
            $seenR = [];
            $seenSR = [];

            $sheetName = in_array('Ingles', $sheetNames, true) ? 'Ingles' : 'Cas_Kategoria';
            $rows = $spreadsheet->getSheetByName($sheetName)->toArray(null, true, true, false);
            $startRow = $sheetName === 'Ingles' ? 2 : 1;

            for ($i = $startRow; $i < count($rows); $i++) {
                $row = $rows[$i];
                if ($sheetName === 'Ingles') {
                    $cEn = trim((string) ($row[0] ?? ''));
                    $cPt = trim((string) ($row[1] ?? $cEn));
                    $rEn = trim((string) ($row[2] ?? ''));
                    $srEn = trim((string) ($row[3] ?? ''));
                } else {
                    $cEn = trim((string) ($row[0] ?? ''));
                    $cPt = $cEn;
                    $rEn = trim((string) ($row[1] ?? ''));
                    $srEn = trim((string) ($row[2] ?? ''));
                }

                if ($cEn === '' && $rEn === '' && $srEn === '') {
                    continue;
                }

                if ($cEn !== '') {
                    [$cCode, $cNameEn] = $this->splitCodeAndName($cEn);
                    [, $cNamePt] = $this->splitCodeAndName($cPt);
                    if ($cCode !== '' && !isset($seenC[$cCode])) {
                        $seenC[$cCode] = true;
                        $catData['rows'][] = [
                            'code' => $cCode,
                            'name' => $cNamePt ?: $cNameEn,
                            'name_en' => $cNameEn,
                            'full_label' => $cPt ?: $cEn,
                            'full_label_en' => $cEn,
                        ];
                        $catData['valid_count']++;
                    }
                }

                if ($rEn !== '' && $cEn !== '') {
                    [$cCode] = $this->splitCodeAndName($cEn);
                    [$rCode, $rName] = $this->splitCodeAndName($rEn);
                    if ($rCode !== '' && !isset($seenR[$rCode])) {
                        $seenR[$rCode] = true;
                        $rubData['rows'][] = [
                            'category_code' => $cCode,
                            'code' => $rCode,
                            'name' => $rName,
                            'name_en' => $rName,
                            'full_label' => $rEn,
                            'full_label_en' => $rEn,
                        ];
                        $rubData['valid_count']++;
                    }
                }

                if ($srEn !== '' && $rEn !== '') {
                    [$rCode] = $this->splitCodeAndName($rEn);
                    [$srCode, $srName] = $this->splitCodeAndName($srEn);
                    if ($srCode !== '' && !isset($seenSR[$srCode])) {
                        $seenSR[$srCode] = true;
                        $subRubData['rows'][] = [
                            'rubric_code' => $rCode,
                            'code' => $srCode,
                            'name' => $srName,
                            'name_en' => $srName,
                            'full_label' => $srEn,
                            'full_label_en' => $srEn,
                        ];
                        $subRubData['valid_count']++;
                    }
                }
            }

            $entities['budget_categories'] = $catData;
            $entities['rubrics'] = $rubData;
            $entities['sub_rubrics'] = $subRubData;
        }

        if (in_array('COMPANHIA', $sheetNames, true)) {
            $entities['companies'] = $this->parseSingleMasterEntity(
                'companies',
                $spreadsheet->getSheetByName('COMPANHIA')->toArray(null, true, true, false),
                $containsMdrhc
            );
        }

        return [
            'contains_mdrhc_sample' => $containsMdrhc,
            'sheets_found' => $sheetNames,
            'entities' => $entities,
        ];
    }

    public function commitMasterData(array $previewEntities): array
    {
        $summary = ['created' => 0, 'updated' => 0];

        DB::transaction(function () use ($previewEntities, &$summary) {
            if (!empty($previewEntities['directions']['rows'])) {
                foreach ($previewEntities['directions']['rows'] as $row) {
                    $m = Direction::updateOrCreate(
                        ['code' => $row['code']],
                        ['name' => $row['name'], 'full_label' => $row['full_label'], 'is_active' => true]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['divisions']['rows'])) {
                foreach ($previewEntities['divisions']['rows'] as $row) {
                    $dir = Direction::where('code', $row['direction_code'])->first();
                    if (!$dir) {
                        continue;
                    }
                    $m = Division::updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'direction_id' => $dir->id,
                            'name' => $row['name'],
                            'full_label' => $row['full_label'],
                            'is_active' => true,
                        ]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['programs']['rows'])) {
                foreach ($previewEntities['programs']['rows'] as $row) {
                    $m = Program::updateOrCreate(
                        ['code' => $row['code']],
                        ['name' => $row['name'], 'full_label' => $row['full_label'], 'is_active' => true]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['sub_programs']['rows'])) {
                foreach ($previewEntities['sub_programs']['rows'] as $row) {
                    $prog = Program::where('code', $row['program_code'])->first();
                    if (!$prog) {
                        continue;
                    }
                    $m = SubProgram::updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'program_id' => $prog->id,
                            'name' => $row['name'],
                            'full_label' => $row['full_label'],
                            'is_active' => true,
                        ]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['activities']['rows'])) {
                foreach ($previewEntities['activities']['rows'] as $row) {
                    $sub = SubProgram::where('code', $row['sub_program_code'])->first();
                    if (!$sub) {
                        continue;
                    }
                    $m = Activity::updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'sub_program_id' => $sub->id,
                            'name' => $row['name'],
                            'full_label' => mb_substr($row['full_label'], 0, 500),
                            'is_active' => true,
                        ]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['funding_sources']['rows'])) {
                foreach ($previewEntities['funding_sources']['rows'] as $row) {
                    $m = FundingSource::updateOrCreate(
                        ['code' => $row['code']],
                        ['name' => $row['name'], 'full_label' => $row['full_label'], 'is_active' => true]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['locations']['rows'])) {
                foreach ($previewEntities['locations']['rows'] as $row) {
                    $m = Location::updateOrCreate(
                        ['code' => $row['code']],
                        ['name' => $row['name'], 'full_label' => $row['full_label'], 'is_active' => true]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['budget_categories']['rows'])) {
                foreach ($previewEntities['budget_categories']['rows'] as $row) {
                    $m = BudgetCategory::updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'name' => $row['name'],
                            'name_en' => $row['name_en'] ?? $row['name'],
                            'full_label' => $row['full_label'],
                            'full_label_en' => $row['full_label_en'] ?? $row['full_label'],
                            'is_active' => true,
                        ]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['rubrics']['rows'])) {
                foreach ($previewEntities['rubrics']['rows'] as $row) {
                    $cat = BudgetCategory::where('code', $row['category_code'])->first();
                    if (!$cat) {
                        continue;
                    }
                    $m = Rubric::updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'budget_category_id' => $cat->id,
                            'name' => $row['name'],
                            'name_en' => $row['name_en'] ?? $row['name'],
                            'full_label' => $row['full_label'],
                            'full_label_en' => $row['full_label_en'] ?? $row['full_label'],
                            'is_active' => true,
                        ]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['sub_rubrics']['rows'])) {
                foreach ($previewEntities['sub_rubrics']['rows'] as $row) {
                    $rub = Rubric::where('code', $row['rubric_code'])->first();
                    if (!$rub) {
                        continue;
                    }
                    $m = SubRubric::updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'rubric_id' => $rub->id,
                            'name' => $row['name'],
                            'name_en' => $row['name_en'] ?? $row['name'],
                            'full_label' => $row['full_label'],
                            'full_label_en' => $row['full_label_en'] ?? $row['full_label'],
                            'is_active' => true,
                        ]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }

            if (!empty($previewEntities['companies']['rows'])) {
                foreach ($previewEntities['companies']['rows'] as $row) {
                    $m = Company::updateOrCreate(
                        ['name' => $row['name']],
                        [
                            'phone' => $row['phone'] ?? null,
                            'address' => $row['address'] ?? null,
                            'status' => 'active',
                        ]
                    );
                    $m->wasRecentlyCreated ? $summary['created']++ : $summary['updated']++;
                }
            }
        });

        $this->audit->log(
            'master_data',
            'import',
            "Importasaun Master Data remata ona ({$summary['created']} kria foun, {$summary['updated']} atualiza).",
            null,
            null,
            $summary
        );

        return $summary;
    }

    /**
     * Parse and validate INPUT_DATA sheet from Excel/CSV by header name.
     */
    public function previewInputData(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if (method_exists($reader, 'listWorksheetNames') && method_exists($reader, 'setLoadSheetsOnly')) {
            $available = $reader->listWorksheetNames($filePath);
            if (in_array('INPUT_DATA', $available, true)) {
                $reader->setLoadSheetsOnly(['INPUT_DATA']);
            }
        }
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->sheetNameExists('INPUT_DATA')
            ? $spreadsheet->getSheetByName('INPUT_DATA')
            : $spreadsheet->getActiveSheet();

        $rawRows = [];
        $emptyStreak = 0;
        foreach ($sheet->getRowIterator() as $rowIdx => $row) {
            $cellIterator = $row->getCellIterator('A', 'AW');
            $cellIterator->setIterateOnlyExistingCells(false);
            $rowVals = [];
            $hasValue = false;
            foreach ($cellIterator as $cell) {
                $v = $cell->getValue();
                if ($v !== null && trim((string) $v) !== '') {
                    $hasValue = true;
                }
                $rowVals[] = $v;
            }
            if ($rowIdx > 1 && !$hasValue) {
                $emptyStreak++;
                if ($emptyStreak >= 20) {
                    break;
                }
                continue;
            }
            $emptyStreak = 0;
            $rawRows[] = $rowVals;
        }
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        if (empty($rawRows)) {
            return ['headers' => [], 'rows' => [], 'summary' => ['total' => 0, 'valid' => 0, 'errors' => 0, 'duplicates' => 0], 'contains_mdrhc_sample' => false];
        }

        // Map headers by normalized name
        $headerMap = [];
        foreach ($rawRows[0] as $colIndex => $headerName) {
            $norm = $this->normalizeHeader((string) $headerName);
            if ($norm !== '') {
                $headerMap[$norm] = $colIndex;
            }
        }

        $directions = Direction::all()->keyBy('code');
        $divisions = Division::all()->keyBy('code');
        $programs = Program::all()->keyBy('code');
        $subPrograms = SubProgram::all()->keyBy('code');
        $activities = Activity::all()->keyBy('code');
        $fundingSources = FundingSource::all()->keyBy('code');
        $categories = BudgetCategory::all()->keyBy('code');
        $rubrics = Rubric::all()->keyBy('code');
        $subRubrics = SubRubric::all()->keyBy('code');
        $locations = Location::all()->keyBy('code');
        $existingNos = ProcurementProcess::pluck('no')->flip()->toArray();

        $seenNos = [];
        $rows = [];
        $validCount = 0;
        $errorCount = 0;
        $dupCount = 0;
        $containsMdrhc = false;

        for ($r = 1; $r < count($rawRows); $r++) {
            $raw = $rawRows[$r];
            $get = fn (string ...$keys) => $this->getByHeaderKeys($raw, $headerMap, $keys);

            $noRaw = $get('NO');
            $cpvRaw = $get('NUMERO CPV');
            $prRaw = $get('NUMERO PR');
            $projectRaw = $get('NOME PROJECTO');

            // Skip completely empty trailing rows
            if ($noRaw === null && $cpvRaw === null && $prRaw === null && $projectRaw === null) {
                continue;
            }

            $rowErrors = [];
            $isDuplicate = false;

            $no = is_numeric($noRaw) ? (int) $noRaw : null;
            if (!$no || $no <= 0) {
                $rowErrors[] = 'Koluna NO inválidu ka mamuk.';
            } elseif (isset($existingNos[$no]) || isset($seenNos[$no])) {
                $isDuplicate = true;
                $rowErrors[] = "Númeru NO '{$no}' duplikadu.";
            }
            if ($no) {
                $seenNos[$no] = true;
            }

            $regDate = $this->parseDate($get('DATA REGISTO IHA SISTEMA'));
            if (!$regDate) {
                $rowErrors[] = 'DATA REGISTO IHA SISTEMA inválidu ka mamuk.';
            }

            $dirVal = (string) ($get('DIRESAUN') ?? '');
            $divVal = (string) ($get('DIVIZAUN') ?? '');
            $fonteVal = (string) ($get('FONTES FINANSAMENTO') ?? '');
            if (str_contains(strtolower($dirVal . ' ' . $fonteVal), 'desenvolvimento rural')) {
                $containsMdrhc = true;
            }

            [$dirCode] = $this->splitCodeAndName($dirVal);
            [$divCode] = $this->splitCodeAndName($divVal);
            $dir = $dirCode !== '' ? ($directions[$dirCode] ?? null) : null;
            $div = $divCode !== '' ? ($divisions[$divCode] ?? null) : null;
            if ($dirVal !== '' && !$dir) {
                $rowErrors[] = "DIRESAUN '{$dirVal}' la hetan iha Master Data.";
            }
            if ($divVal !== '' && !$div) {
                $rowErrors[] = "DIVIZAUN '{$divVal}' la hetan iha Master Data.";
            } elseif ($dir && $div && $div->direction_id !== $dir->id) {
                $rowErrors[] = "DIVIZAUN '{$div->code}' la pertense ba DIRESAUN '{$dir->code}'.";
            }

            [$fonteCode] = $this->splitCodeAndName($fonteVal);
            $fonte = $fonteCode !== '' ? ($fundingSources[$fonteCode] ?? null) : null;
            if ($fonteVal !== '' && !$fonte) {
                $rowErrors[] = "FONTES FINANSAMENTO '{$fonteVal}' la hetan iha Master Data.";
            }

            $catVal = (string) ($get('KATEGORIA ORCAMENTO') ?? '');
            $rubVal = (string) ($get('RUBRIKA') ?? '');
            $subRubVal = (string) ($get('SUB RUBRIKA ORCAMENTO CONTRATO') ?? '');
            [$catCode] = $this->splitCodeAndName($catVal);
            [$rubCode] = $this->splitCodeAndName($rubVal);
            [$subRubCode] = $this->splitCodeAndName($subRubVal);
            $cat = $catCode !== '' ? ($categories[$catCode] ?? null) : null;
            $rub = $rubCode !== '' ? ($rubrics[$rubCode] ?? null) : null;
            $subRub = $subRubCode !== '' ? ($subRubrics[$subRubCode] ?? null) : null;
            if ($catVal !== '' && !$cat) {
                $rowErrors[] = "KATEGORIA ORCAMENTO '{$catVal}' la hetan iha Master Data.";
            }
            if ($rubVal !== '' && !$rub) {
                $rowErrors[] = "RUBRIKA '{$rubVal}' la hetan iha Master Data.";
            } elseif ($cat && $rub && $rub->budget_category_id !== $cat->id) {
                $rowErrors[] = "RUBRIKA '{$rub->code}' la pertense ba KATEGORIA '{$cat->code}'.";
            }
            if ($subRubVal !== '' && !$subRub) {
                $rowErrors[] = "SUB RUBRIKA '{$subRubVal}' la hetan iha Master Data.";
            } elseif ($rub && $subRub && $subRub->rubric_id !== $rub->id) {
                $rowErrors[] = "SUB RUBRIKA '{$subRub->code}' la pertense ba RUBRIKA '{$rub->code}'.";
            }

            // Optional programmatic columns if present in file
            $progVal = (string) ($get('PROGRAMA', 'PGORRAMA') ?? '');
            $subProgVal = (string) ($get('SUB PROGRAMA') ?? '');
            $actVal = (string) ($get('ATIVIDADE') ?? '');
            [$progCode] = $this->splitCodeAndName($progVal);
            [$subProgCode] = $this->splitCodeAndName($subProgVal);
            [$actCode] = $this->splitCodeAndName($actVal);
            $prog = $progCode !== '' ? ($programs[$progCode] ?? null) : null;
            $subProg = $subProgCode !== '' ? ($subPrograms[$subProgCode] ?? null) : null;
            $act = $actCode !== '' ? ($activities[$actCode] ?? null) : null;
            if ($prog && $subProg && $subProg->program_id !== $prog->id) {
                $rowErrors[] = "SUB PROGRAMA '{$subProg->code}' la pertense ba PROGRAMA '{$prog->code}'.";
            }
            if ($subProg && $act && $act->sub_program_id !== $subProg->id) {
                $rowErrors[] = "ATIVIDADE '{$act->code}' la pertense ba SUB PROGRAMA '{$subProg->code}'.";
            }

            $locVal = (string) ($get('LOKAL IMPLEMENTASAUN') ?? '');
            [$locCode] = $this->splitCodeAndName($locVal);
            $loc = $locCode !== '' ? ($locations[$locCode] ?? null) : null;

            $orcOrig = $this->parseNumeric($get('ORCAMENTO ORIGINAL'));
            $altOrc = $this->parseNumeric($get('+/- ORCAMENTO'));
            $gasta = $this->parseNumeric($get('GASTA'), true);

            if ($orcOrig < 0) {
                $rowErrors[] = 'ORCAMENTO ORIGINAL labele negativu.';
            }

            $startDate = $this->parseDate($get('DATA HAHU KONTRATU'));
            $endDate = $this->parseDate($get('DATA REMATA KONTRATU'));
            if ($startDate && $endDate && $endDate->lt($startDate)) {
                $rowErrors[] = 'DATA REMATA KONTRATU antes liu DATA HAHU KONTRATU.';
            }

            $altDate = $this->parseDate($get('ALTERASAUN DATA'));
            $advDate = $this->parseDate($get('DATA PAGO ADIANTAMENTO'));
            $retDate = $this->parseDate($get('DATA PAGO RETENSAUN'));
            $paidDate = $this->parseDate($get('DATA PAGO'));

            $pctAdvRaw = $get('PORCENTO ADIANTAMENTO');
            $pctAdv = null;
            if ($pctAdvRaw !== null && $pctAdvRaw !== '') {
                $numPct = (float) str_replace(['%', ' '], '', (string) $pctAdvRaw);
                if ($numPct > 0 && $numPct <= 1) {
                    $numPct *= 100;
                }
                if (in_array((int) round($numPct), [25, 50, 75, 100], true)) {
                    $pctAdv = (int) round($numPct);
                }
            }

            $status = empty($rowErrors) ? 'valid' : ($isDuplicate ? 'duplicate' : 'error');
            if ($status === 'valid') {
                $validCount++;
            } elseif ($status === 'duplicate') {
                $dupCount++;
            } else {
                $errorCount++;
            }

            $rows[] = [
                'excel_row' => $r + 1,
                'status' => $status,
                'errors' => $rowErrors,
                'data' => [
                    'no' => $no,
                    'data_registo_iha_sistema' => $regDate?->format('Y-m-d'),
                    'numero_cpv' => $this->cleanString($cpvRaw),
                    'numero_pr' => $this->cleanString($prRaw),
                    'direction_id' => $dir?->id,
                    'direction_label' => $dirVal,
                    'division_id' => $div?->id,
                    'division_label' => $divVal,
                    'program_id' => $prog?->id,
                    'sub_program_id' => $subProg?->id,
                    'activity_id' => $act?->id,
                    'funding_source_id' => $fonte?->id,
                    'budget_category_id' => $cat?->id,
                    'budget_category_code' => $cat?->code,
                    'rubric_id' => $rub?->id,
                    'sub_rubric_id' => $subRub?->id,
                    'location_id' => $loc?->id,
                    'orcamento_original' => $orcOrig,
                    'alteracao_orcamento' => $altOrc,
                    'gasta' => $gasta,
                    'data_pago_adiantamento' => $advDate?->format('Y-m-d'),
                    'porcento_adiantamento' => $pctAdv,
                    'pagamento_ba_retensaun' => $this->cleanString($get('PAGAMENTO BA RETENSAUN')),
                    'data_pago_retensaun' => $retDate?->format('Y-m-d'),
                    'tinan' => is_numeric($get('TINAN')) ? (int) $get('TINAN') : null,
                    'data_hahu_kontratu' => $startDate?->format('Y-m-d'),
                    'data_remata_kontratu' => $endDate?->format('Y-m-d'),
                    'alterasaun_data' => $altDate?->format('Y-m-d'),
                    'nome_projecto' => $this->cleanString($projectRaw),
                    'ponto_fokal' => $this->cleanString($get('PONTO FOKAL')),
                    'numero_po' => $this->cleanString($get('NUMERO PO')),
                    'lokalizasaun_projetu' => $this->cleanString($get('LOKALIZASAUN PROJETU')),
                    'prosesu_aprovisionamento' => $this->cleanString($get('PROSESU APROVISIONAMENTO')),
                    'vendor_name' => $this->cleanString($get('VENDOR')),
                    'numero_telefone' => $this->cleanString($get('NUMERO TELEFONE')),
                    'data_pago' => $paidDate?->format('Y-m-d'),
                    'categoria' => $this->cleanString($get('CATEGORIA')),
                    'observasaun' => $this->cleanString($get('OBSERVASAUN')),
                    'status_prosesu' => $this->cleanString($get('STATUS PROSESU')),
                    'nota_observasaun' => $this->cleanString($get('NOTA OBSERVASAUN')),
                    'status_excel' => $this->cleanString($get('STATUS')),
                ],
            ];
        }

        return [
            'headers' => array_keys($headerMap),
            'rows' => $rows,
            'contains_mdrhc_sample' => $containsMdrhc,
            'summary' => [
                'total' => count($rows),
                'valid' => $validCount,
                'errors' => $errorCount,
                'duplicates' => $dupCount,
            ],
        ];
    }

    public function commitInputData(array $previewRows): array
    {
        $imported = 0;
        $skipped = 0;
        $userId = Auth::id();

        DB::transaction(function () use ($previewRows, $userId, &$imported, &$skipped) {
            foreach ($previewRows as $item) {
                if (($item['status'] ?? '') !== 'valid') {
                    $skipped++;
                    continue;
                }

                $d = $item['data'];
                $cat = !empty($d['budget_category_id']) ? BudgetCategory::find($d['budget_category_id']) : null;

                $companyId = null;
                if (!empty($d['vendor_name'])) {
                    $company = Company::firstOrCreate(
                        ['name' => $d['vendor_name']],
                        ['phone' => $d['numero_telefone'] ?? null, 'status' => 'active']
                    );
                    $companyId = $company->id;
                }

                $calc = $this->calculator->calculateFinancials(
                    $d['orcamento_original'],
                    $d['alteracao_orcamento'],
                    $d['gasta'],
                    $cat,
                    $d['categoria']
                );

                $workflowStatus = $this->mapExcelStatusToWorkflow($d['prosesu_aprovisionamento'], $d['status_prosesu'], $d['status_excel']);

                $process = ProcurementProcess::create([
                    'no' => $d['no'],
                    'data_registo_iha_sistema' => $d['data_registo_iha_sistema'],
                    'numero_cpv' => $d['numero_cpv'],
                    'numero_pr' => $d['numero_pr'],
                    'direction_id' => $d['direction_id'],
                    'division_id' => $d['division_id'],
                    'program_id' => $d['program_id'],
                    'sub_program_id' => $d['sub_program_id'],
                    'activity_id' => $d['activity_id'],
                    'funding_source_id' => $d['funding_source_id'],
                    'budget_category_id' => $d['budget_category_id'],
                    'rubric_id' => $d['rubric_id'],
                    'sub_rubric_id' => $d['sub_rubric_id'],
                    'location_id' => $d['location_id'],
                    'tinan' => $d['tinan'],
                    'nome_projecto' => $d['nome_projecto'],
                    'ponto_fokal' => $d['ponto_fokal'],
                    'numero_po' => $d['numero_po'],
                    'lokalizasaun_projetu' => $d['lokalizasaun_projetu'],
                    'prosesu_aprovisionamento' => $d['prosesu_aprovisionamento'],
                    'company_id' => $companyId,
                    'vendor_name_snapshot' => $d['vendor_name'],
                    'numero_telefone' => $d['numero_telefone'],
                    'data_pago' => $d['data_pago'],
                    'categoria' => $d['categoria'],
                    'observasaun' => $d['observasaun'],
                    'status_prosesu' => $d['status_prosesu'],
                    'assinatura' => $calc['assinatura'],
                    'nota_observasaun' => $d['nota_observasaun'],
                    'status' => $d['status_excel'],
                    'workflow_status' => $workflowStatus,
                    'created_by' => $userId,
                    'updated_by' => $userId,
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
                    'recorded_by' => $userId,
                ]);

                if ($calc['gasta'] !== null) {
                    FinancialHistory::create([
                        'procurement_process_id' => $process->id,
                        'field_name' => 'gasta',
                        'previous_value' => null,
                        'new_value' => $calc['gasta'],
                        'note' => 'Importa liuhosi Excel INPUT_DATA',
                        'changed_by' => $userId,
                        'created_at' => now(),
                    ]);
                }

                Advance::create([
                    'procurement_process_id' => $process->id,
                    'valor_pedidu_adiantamento' => $calc['valor_pedidu_adiantamento'],
                    'data_pago_adiantamento' => $d['data_pago_adiantamento'],
                    'porcento_adiantamento' => $d['porcento_adiantamento'],
                    'updated_by' => $userId,
                ]);

                Retention::create([
                    'procurement_process_id' => $process->id,
                    'valor_retensaun' => $calc['valor_retensaun'],
                    'pagamento_ba_retensaun' => $d['pagamento_ba_retensaun'],
                    'data_pago_retensaun' => $d['data_pago_retensaun'],
                    'updated_by' => $userId,
                ]);

                $start = $d['data_hahu_kontratu'] ? Carbon::parse($d['data_hahu_kontratu']) : null;
                $end = $d['data_remata_kontratu'] ? Carbon::parse($d['data_remata_kontratu']) : null;
                $daysMeta = $this->calculator->calculateContractDays($start, $end);

                Contract::create([
                    'procurement_process_id' => $process->id,
                    'data_hahu_kontratu' => $d['data_hahu_kontratu'],
                    'data_remata_kontratu' => $d['data_remata_kontratu'],
                    'total_loron_kontratu' => $daysMeta['days'],
                    'total_loron_kontratu_label' => $daysMeta['label'],
                    'alterasaun_data' => $d['alterasaun_data'],
                    'updated_by' => $userId,
                ]);

                ProcessStatusHistory::create([
                    'procurement_process_id' => $process->id,
                    'previous_status' => null,
                    'new_status' => $workflowStatus,
                    'justification' => 'Rejistu importa husi folha INPUT_DATA',
                    'changed_by' => $userId,
                    'created_at' => now(),
                ]);

                Approval::create([
                    'procurement_process_id' => $process->id,
                    'required_level' => $calc['assinatura'],
                    'status' => strtoupper((string) $d['status_excel']) === 'APROVADO' ? 'approved' : 'pending',
                    'approved_by' => strtoupper((string) $d['status_excel']) === 'APROVADO' ? $userId : null,
                    'approved_at' => strtoupper((string) $d['status_excel']) === 'APROVADO' ? now() : null,
                    'notes' => 'Estadu inisiál importa husi Excel',
                ]);

                $imported++;
            }
        });

        $this->audit->log(
            'importacao',
            'import',
            "Importasaun INPUT_DATA remata ona: prosesu {$imported} importa, {$skipped} ignora.",
            null,
            null,
            ['imported' => $imported, 'skipped' => $skipped]
        );

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function parseSingleMasterEntity(string $entity, array $rows, bool &$containsMdrhc): array
    {
        $result = ['rows' => [], 'errors' => [], 'duplicates' => 0, 'valid_count' => 0];
        $seen = [];

        foreach ($rows as $idx => $row) {
            if ($entity === 'companies') {
                $name = trim((string) ($row[0] ?? ''));
                if ($name === '' || in_array(strtoupper($name), ['COMPAHIA', 'COMPANHIA', 'NOME'], true)) {
                    continue;
                }
                $key = strtolower($name);
                if (isset($seen[$key])) {
                    $result['duplicates']++;
                    continue;
                }
                $seen[$key] = true;
                $result['rows'][] = [
                    'name' => $name,
                    'phone' => $this->cleanString($row[1] ?? null),
                    'address' => $this->cleanString($row[2] ?? null),
                ];
                $result['valid_count']++;
                continue;
            }

            $val = trim((string) ($row[0] ?? ''));
            if ($val === '' || in_array(strtoupper($val), ['COLUMN1', 'FONTENS FINANSAMENTO', 'LOKAL IMPLEMENTASAUN', 'DIRESAUN', 'PGROGRAMA'], true)) {
                continue;
            }
            if (str_contains(strtolower($val), 'desenvolvimento rural')) {
                $containsMdrhc = true;
            }
            [$code, $name] = $this->splitCodeAndName($val);
            if ($code === '') {
                $result['errors'][] = "Linha " . ($idx + 1) . ": código inválido em '{$val}'.";
                continue;
            }
            if (isset($seen[$code])) {
                $result['duplicates']++;
                continue;
            }
            $seen[$code] = true;
            $result['rows'][] = ['code' => $code, 'name' => $name, 'full_label' => $val];
            $result['valid_count']++;
        }

        return $result;
    }

    private function splitCodeAndName(string $value): array
    {
        $value = trim($value);
        if ($value === '') {
            return ['', ''];
        }
        if (str_contains($value, ':')) {
            [$code, $name] = explode(':', $value, 2);
            return [trim($code), trim($name)];
        }
        return [trim($value), trim($value)];
    }

    private function normalizeHeader(string $header): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim($header)));
    }

    private function getByHeaderKeys(array $row, array $headerMap, array $keys): mixed
    {
        foreach ($keys as $k) {
            $norm = $this->normalizeHeader($k);
            if (isset($headerMap[$norm])) {
                return $row[$headerMap[$norm]] ?? null;
            }
        }
        return null;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value));
            } catch (\Throwable) {
                return null;
            }
        }
        $str = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, $str);
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($str);
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseNumeric(mixed $value, bool $nullable = false): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return $nullable ? null : 0.0;
        }
        $clean = str_replace(['$', ',', ' '], '', (string) $value);
        return is_numeric($clean) ? (float) $clean : ($nullable ? null : 0.0);
    }

    private function cleanString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        return $s === '' ? null : $s;
    }

    private function mapExcelStatusToWorkflow(?string $prosesu, ?string $statusProsesu, ?string $statusExcel): string
    {
        if (strtolower((string) $statusProsesu) === 'arquivo') {
            return 'Konkluidu';
        }
        return match ($prosesu) {
            'Pagamento' => 'Pagamentu',
            'Assina Kontratu' => 'Kontratu Asinadu',
            'Produs PO' => 'Iha Ezekusaun',
            'Publikasaun Tender' => 'Iha Konkursu',
            'Avaliasaun' => 'Iha Análize',
            'Submisaun Dokumentus' => 'Submete ona',
            default => strtoupper((string) $statusExcel) === 'APROVADO' ? 'Aprovadu' : 'Raskunhu',
        };
    }
}

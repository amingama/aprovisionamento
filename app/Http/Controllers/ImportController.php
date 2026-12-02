<?php

namespace App\Http\Controllers;

use App\Services\ExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function __construct(private readonly ExcelImportService $importer) {}

    public function index(): View
    {
        $preview = null;
        if (session()->has('input_data_preview_id')) {
            $previewFile = 'imports/' . session('input_data_preview_id') . '.json';
            if (Storage::exists($previewFile)) {
                $preview = json_decode(Storage::get($previewFile), true);
            }
        }

        return view('import.index', [
            'preview' => $preview,
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        $path = $request->file('file')->store('imports');
        $fullPath = Storage::path($path);

        $preview = $this->importer->previewInputData($fullPath);
        $previewId = (string) Str::uuid();
        Storage::put("imports/{$previewId}.json", json_encode($preview, JSON_UNESCAPED_UNICODE));

        return redirect()->route('import.index')->with('input_data_preview_id', $previewId);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $previewId = $request->input('preview_id');
        if (!$previewId || !Storage::exists("imports/{$previewId}.json")) {
            return redirect()->route('import.index')->withErrors(['import' => 'Pré-vizualizasaun liu ona tempu. Karrega fali dokumentu.']);
        }

        $preview = json_decode(Storage::get("imports/{$previewId}.json"), true);

        if (!empty($preview['contains_mdrhc_sample']) && !$request->boolean('confirm_sample_import')) {
            return redirect()->route('import.index')
                ->with('input_data_preview_id', $previewId)
                ->withErrors(['confirm_sample_import' => 'Dokumentu ida-ne\'e iha dadus ezemplu MDRHC nian. Konfirma esplisitamente molok importa ba baze de dadus.']);
        }

        $result = $this->importer->commitInputData($preview['rows'] ?? []);
        Storage::delete("imports/{$previewId}.json");

        return redirect()->route('import.index')->with(
            'success',
            "Importasaun remata ona: prosesu {$result['imported']} importa, liña {$result['skipped']} ignora."
        );
    }
}

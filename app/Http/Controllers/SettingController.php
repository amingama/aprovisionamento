<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        $settings = SystemSetting::all()->keyBy('key');

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:255'],
            'unit_name' => ['required', 'string', 'max:255'],
            'countdown_alert_days_1' => ['required', 'integer', 'min:1', 'max:365'],
            'countdown_alert_days_2' => ['required', 'integer', 'min:1', 'max:365'],
            'countdown_alert_days_3' => ['required', 'integer', 'min:1', 'max:365'],
            'countdown_rule_confirmed' => ['nullable', 'boolean'],
            'advance_pct_rule_confirmed' => ['nullable', 'boolean'],
            'advance_pct_require_505' => ['nullable', 'boolean'],
            'messaging_max_file_size_mb' => ['nullable', 'integer', 'min:1', 'max:50'],
            'messaging_edit_window_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
        ]);

        $old = SystemSetting::pluck('value', 'key')->toArray();

        SystemSetting::setValue('institution_name', $validated['institution_name'], 'general');
        SystemSetting::setValue('unit_name', $validated['unit_name'], 'general');
        SystemSetting::setValue('countdown_alert_days_1', $validated['countdown_alert_days_1'], 'contracts');
        SystemSetting::setValue('countdown_alert_days_2', $validated['countdown_alert_days_2'], 'contracts');
        SystemSetting::setValue('countdown_alert_days_3', $validated['countdown_alert_days_3'], 'contracts');
        SystemSetting::setValue('countdown_rule_confirmed', $request->boolean('countdown_rule_confirmed') ? '1' : '0', 'contracts');
        SystemSetting::setValue('advance_pct_rule_confirmed', $request->boolean('advance_pct_rule_confirmed') ? '1' : '0', 'financial');
        SystemSetting::setValue('advance_pct_require_505', $request->boolean('advance_pct_require_505') ? '1' : '0', 'financial');
        if (!empty($validated['messaging_max_file_size_mb'])) {
            SystemSetting::setValue('messaging_max_file_size_mb', $validated['messaging_max_file_size_mb'], 'messaging');
        }
        if (!empty($validated['messaging_edit_window_minutes'])) {
            SystemSetting::setValue('messaging_edit_window_minutes', $validated['messaging_edit_window_minutes'], 'messaging');
        }

        $this->audit->log('configuracoes', 'edit', 'Konfigurasaun sistema nian atualiza ona.', null, $old, $validated);

        return back()->with('success', 'Konfigurasaun rai ho susesu.');
    }

    public function backupDatabase(Request $request): StreamedResponse
    {
        $this->audit->log('configuracoes', 'backup', 'Backup baze de dadus jera husi ' . $request->user()->name . '.');

        $filename = 'backup_aprovisionamento_mi_' . now()->format('Ymd_His') . '.sql';

        return new StreamedResponse(function () {
            $pdo = DB::connection()->getPdo();
            $tables = DB::select('SHOW TABLES');
            $out = fopen('php://output', 'w');
            fwrite($out, "-- Backup Sistema de Aprovisionamento - Ministério do Interior\n");
            fwrite($out, "-- Data: " . now()->toDateTimeString() . "\n");
            fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($tables as $t) {
                $tableName = array_values((array) $t)[0];
                $create = DB::select("SHOW CREATE TABLE `{$tableName}`");
                $createSql = $create[0]->{'Create Table'} ?? '';
                fwrite($out, "DROP TABLE IF EXISTS `{$tableName}`;\n{$createSql};\n\n");

                $rows = DB::table($tableName)->get();
                foreach ($rows as $row) {
                    $vals = array_map(function ($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote((string) $v);
                    }, (array) $row);
                    $cols = array_map(fn ($c) => "`{$c}`", array_keys((array) $row));
                    fwrite($out, "INSERT INTO `{$tableName}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n");
                }
                fwrite($out, "\n");
            }

            fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($out);
        }, 200, [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}

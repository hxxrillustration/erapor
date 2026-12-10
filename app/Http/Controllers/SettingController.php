<?php

namespace App\Http\Controllers;

use App\Models\ReportTemplate;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        $settings = SchoolSetting::current();
        $templates = ReportTemplate::all();

        return view('settings.index', compact('settings', 'templates'));
    }

    public function update(Request $request)
    {
        $settings = SchoolSetting::current();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'headmaster_name' => ['nullable', 'string', 'max:100'],
            'headmaster_nip' => ['nullable', 'string', 'max:50'],
            'headmaster_name_sd' => ['nullable', 'string', 'max:100'],
            'headmaster_name_smp' => ['nullable', 'string', 'max:100'],
            'headmaster_nip_sd' => ['nullable', 'string', 'max:50'],
            'headmaster_nip_smp' => ['nullable', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:50'],
            'kkm' => ['required', 'integer', 'between:0,100'],
            'ranking_enabled' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'rules' => ['required', 'array', 'min:1'],
            'rules.*.min' => ['required', 'integer', 'between:0,100'],
            'rules.*.label' => ['required', 'string', 'max:5'],
        ]);

        $rules = collect($data['rules'])->map(fn ($rule) => [
            'min' => (int) $rule['min'],
            'label' => strtoupper($rule['label']),
        ])->values()->all();

        $payload = collect($data)->except(['logo', 'rules'])->all();
        $payload['predikat_rules'] = $rules;
        $payload['ranking_enabled'] = $request->boolean('ranking_enabled');

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo-'.time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads'), $filename);
            $payload['logo_path'] = 'uploads/'.$filename;
        }

        $settings->update($payload);

        foreach ($request->input('templates', []) as $id => $template) {
            $row = ReportTemplate::find($id);
            if (! $row) {
                continue;
            }
            $row->update([
                'name' => $template['name'] ?? $row->name,
                'sections' => [
                    'sikap' => isset($template['sections']['sikap']),
                    'pengetahuan' => isset($template['sections']['pengetahuan']),
                    'keterampilan' => isset($template['sections']['keterampilan']),
                    'ekstrakurikuler' => isset($template['sections']['ekstrakurikuler']),
                    'prestasi' => isset($template['sections']['prestasi']),
                    'ketidakhadiran' => isset($template['sections']['ketidakhadiran']),
                    'catatan' => isset($template['sections']['catatan']),
                    'tanggapan' => isset($template['sections']['tanggapan']),
                    'pengesahan' => isset($template['sections']['pengesahan']),
                ],
            ]);
        }

        return back()->with('success', 'Pengaturan sekolah disimpan.');
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'jenjang' => ['required', 'in:SD,SMP,ALL'],
            'level' => ['nullable', 'integer', 'between:1,9'],
        ]);

        ReportTemplate::create([
            'name' => $data['name'],
            'jenjang' => $data['jenjang'],
            'level' => $data['level'] ?? null,
            'sections' => ReportTemplate::DEFAULT_SECTIONS,
            'is_active' => true,
        ]);

        return back()->with('success', 'Template rapor ditambahkan.');
    }

    public function destroyTemplate(ReportTemplate $template)
    {
        $template->delete();

        return back()->with('success', 'Template rapor dihapus.');
    }

    /** Unduh cadangan database dalam bentuk file .sql. */
    public function backup()
    {
        $tables = collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0])->all();
        $lines = ["-- Backup E-Rapor ".date('Y-m-d H:i:s'), 'SET FOREIGN_KEY_CHECKS=0;', ''];

        foreach ($tables as $table) {
            $create = DB::select('SHOW CREATE TABLE `'.$table.'`')[0];
            $lines[] = 'DROP TABLE IF EXISTS `'.$table.'`;';
            $lines[] = array_values((array) $create)[1].';';
            $lines[] = '';

            foreach (DB::table($table)->cursor() as $row) {
                $values = collect((array) $row)->map(function ($value) {
                    if ($value === null) {
                        return 'NULL';
                    }

                    return DB::getPdo()->quote((string) $value);
                })->implode(', ');
                $lines[] = 'INSERT INTO `'.$table.'` VALUES ('.$values.');';
            }
            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => 'attachment; filename="backup-erapor-'.date('Ymd-His').'.sql"',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Services\GradeService;
use App\Support\Tanggal;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class ReportCardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $service = GradeService::make();
        $semester = Semester::active();
        $semesters = Semester::with('academicYear')->orderByDesc('id')->get();

        if ($request->filled('semester_id')) {
            $semester = Semester::with('academicYear')->find($request->input('semester_id')) ?? $semester;
        }

        $classes = SchoolClass::orderBy('level');
        if ($user->isHomeroom()) {
            $classes->where('homeroom_teacher_id', $user->teacher?->id);
        }
        $classes = $classes->get();

        $classId = $request->input('class_id', $classes->first()?->id);
        if ($user->isHomeroom() && ! $classes->pluck('id')->contains((int) $classId)) {
            $classId = $classes->first()?->id;
        }

        $class = $classes->firstWhere('id', (int) $classId);

        $students = $class
            ? Student::where('class_id', $class->id)->orderBy('name')->get()
            : collect();

        if ($class && $semester) {
            foreach ($students as $student) {
                $service->ensureCard($student, $semester);
            }
        }

        $cards = ReportCard::with('student')
            ->when($class, fn ($q) => $q->where('class_id', $class->id))
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->get()
            ->keyBy('student_id');

        $stats = [
            'total' => $students->count(),
            'done' => $cards->whereIn('status', ['lengkap', 'disahkan'])->count(),
            'draft' => $cards->where('status', 'proses')->count(),
            'empty' => $cards->where('status', 'belum')->count(),
            'approved' => $cards->where('status', 'disahkan')->count(),
        ];
        $stats['progress'] = $stats['total'] ? round($stats['done'] / $stats['total'] * 100) : 0;

        return view('reports.index', compact('classes', 'class', 'students', 'cards', 'stats', 'semester', 'semesters', 'user'));
    }

    public function edit(Request $request, ReportCard $report)
    {
        $this->authorizeCard($request, $report);
        $report->load(['student.schoolClass', 'schoolClass', 'semester.academicYear', 'attitudes', 'knowledgeScores', 'skillScores', 'extracurriculars', 'achievements', 'attendance', 'homeroomNote', 'parentResponse', 'template']);

        $service = GradeService::make();
        $subjects = $service->subjectsFor($report)->groupBy('group_name');
        $knowledge = $report->knowledgeScores->keyBy('subject_id');
        $skills = $report->skillScores->keyBy('subject_id');
        $attitudes = $report->attitudes->keyBy('type');
        $sections = $report->template?->sectionsOr() ?? \App\Models\ReportTemplate::DEFAULT_SECTIONS;

        $autoDescriptions = [];
        foreach ($service->subjectsFor($report) as $subject) {
            $autoDescriptions[$subject->id] = [
                'pengetahuan' => $service->autoDescription($subject, null, 'pengetahuan'),
                'keterampilan' => $service->autoDescription($subject, null, 'keterampilan'),
                'competency' => $subject->competency,
                'kkm' => $subject->effectiveKkm(),
            ];
        }

        return view('reports.edit', compact('report', 'subjects', 'knowledge', 'skills', 'attitudes', 'sections', 'autoDescriptions'));
    }

    public function update(Request $request, ReportCard $report)
    {
        $this->authorizeCard($request, $report);

        if ($report->status === 'disahkan') {
            return back()->with('error', 'Rapor sudah disahkan. Minta kepala sekolah membuka pengesahan sebelum mengubah nilai.');
        }

        $data = $request->validate([
            'spiritual_predikat' => ['nullable', 'string', 'max:20'],
            'spiritual_deskripsi' => ['nullable', 'string', 'max:1000'],
            'sosial_predikat' => ['nullable', 'string', 'max:20'],
            'sosial_deskripsi' => ['nullable', 'string', 'max:1000'],
            'knowledge' => ['nullable', 'array'],
            'knowledge.*.score' => ['nullable', 'numeric', 'between:0,100'],
            'knowledge.*.desc' => ['nullable', 'string', 'max:1000'],
            'skill' => ['nullable', 'array'],
            'skill.*.score' => ['nullable', 'numeric', 'between:0,100'],
            'skill.*.desc' => ['nullable', 'string', 'max:1000'],
            'extra' => ['nullable', 'array'],
            'extra.*.name' => ['nullable', 'string', 'max:100'],
            'extra.*.predikat' => ['nullable', 'string', 'max:20'],
            'extra.*.keterangan' => ['nullable', 'string', 'max:150'],
            'achievements' => ['nullable', 'array'],
            'achievements.*.jenis' => ['nullable', 'string', 'max:100'],
            'achievements.*.keterangan' => ['nullable', 'string', 'max:150'],
            'sakit' => ['nullable', 'integer', 'min:0', 'max:365'],
            'izin' => ['nullable', 'integer', 'min:0', 'max:365'],
            'alpha' => ['nullable', 'integer', 'min:0', 'max:365'],
            'note' => ['nullable', 'string', 'max:2000'],
            'parent_response' => ['nullable', 'string', 'max:2000'],
        ]);

        $service = GradeService::make();

        DB::transaction(function () use ($request, $report, $data, $service) {
            foreach (['spiritual' => 'spiritual', 'sosial' => 'sosial'] as $type) {
                $report->attitudes()->updateOrCreate(
                    ['type' => $type],
                    [
                        'predikat' => $data[$type.'_predikat'] ?? null,
                        'deskripsi' => $data[$type.'_deskripsi'] ?? null,
                    ]
                );
            }

            foreach (['knowledge' => 'knowledgeScores', 'skill' => 'skillScores'] as $input => $relation) {
                foreach (($data[$input] ?? []) as $subjectId => $row) {
                    $subject = Subject::find($subjectId);
                    if (! $subject) {
                        continue;
                    }

                    $score = ($row['score'] ?? '') === '' ? null : (float) $row['score'];
                    $description = trim((string) ($row['desc'] ?? ''));

                    if ($score !== null && $description === '') {
                        $description = $service->autoDescription($subject, $score, $input === 'skill' ? 'keterampilan' : 'pengetahuan');
                    }

                    $report->{$relation}()->updateOrCreate(
                        ['subject_id' => $subjectId],
                        [
                            'score' => $score,
                            'predikat' => $service->predikat($score),
                            'deskripsi' => $description ?: null,
                        ]
                    );
                }
            }

            $report->extracurriculars()->delete();
            foreach (($data['extra'] ?? []) as $index => $row) {
                if (empty(trim((string) ($row['name'] ?? '')))) {
                    continue;
                }
                $report->extracurriculars()->create([
                    'name' => $row['name'],
                    'predikat' => $row['predikat'] ?? null,
                    'keterangan' => $row['keterangan'] ?? null,
                    'sort' => $index + 1,
                ]);
            }

            $report->achievements()->delete();
            foreach (($data['achievements'] ?? []) as $index => $row) {
                if (empty(trim((string) ($row['jenis'] ?? '')))) {
                    continue;
                }
                $report->achievements()->create([
                    'jenis' => $row['jenis'],
                    'keterangan' => $row['keterangan'] ?? null,
                    'sort' => $index + 1,
                ]);
            }

            $report->attendance()->updateOrCreate([], [
                'sakit' => (int) ($data['sakit'] ?? 0),
                'izin' => (int) ($data['izin'] ?? 0),
                'alpha' => (int) ($data['alpha'] ?? 0),
            ]);

            $report->homeroomNote()->updateOrCreate([], ['note' => $data['note'] ?? null]);
            $report->parentResponse()->updateOrCreate([], ['response' => $data['parent_response'] ?? null]);

            $report->homeroom_teacher_id = $report->homeroom_teacher_id ?: $report->schoolClass?->homeroom_teacher_id;
            $report->save();

            $service->syncPredikat($report);
            $service->recalculate($report);
        });

        $service->recalculateRanking($report->schoolClass, $report->semester);

        return redirect()->route('reports.edit', $report)->with('success', 'Rapor '.$report->student->name.' disimpan.');
    }

    /** Deskripsi otomatis untuk form (dipanggil lewat AJAX). */
    public function autoDescription(Request $request, ReportCard $report)
    {
        $this->authorizeCard($request, $report);
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'score' => ['nullable', 'numeric', 'between:0,100'],
            'type' => ['required', 'in:pengetahuan,keterampilan'],
        ]);

        $service = GradeService::make();
        $subject = Subject::findOrFail($data['subject_id']);
        $score = $data['score'] === null || $data['score'] === '' ? null : (float) $data['score'];

        return response()->json([
            'description' => $service->autoDescription($subject, $score, $data['type']),
            'predikat' => $service->predikat($score),
        ]);
    }

    public function preview(Request $request, ReportCard $report)
    {
        $this->authorizeCard($request, $report);

        return view('reports.print', $this->printData($report) + ['pdf' => false]);
    }

    public function pdf(Request $request, ReportCard $report)
    {
        $this->authorizeCard($request, $report);
        $data = $this->printData($report);

        $pdf = Pdf::loadView('reports.print', $data + ['pdf' => true])
            ->setPaper('a4')
            ->setOption(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => true, 'dpi' => 120]);

        return $pdf->download('rapor-'.$report->student->nis.'-'.$report->semester->term.'.pdf');
    }

    public function word(Request $request, ReportCard $report)
    {
        $this->authorizeCard($request, $report);
        $data = $this->printData($report);
        $settings = $data['settings'];
        $card = $data['card'];
        $student = $card->student;

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);
        $phpWord->setDefaultParagraphStyle(['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.0]);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginLeft' => 867,
            'marginRight' => 619,
            'marginTop' => 1100,
            'marginBottom' => 419,
        ]);

        $noBorder = ['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 0, 'alignment' => Jc::LEFT];
        $grid = ['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 57, 'alignment' => Jc::LEFT];
        $head = ['bgColor' => 'F8F8FF'];

        // ---------- Kop identitas (3 kolom) ----------
        $kop = $section->addTable($noBorder);
        $kop->addRow();
        $kop->addCell(2100)->addText('Nama Sekolah', [], ['indent' => 120]);
        $kop->addCell(1356)->addText(':');
        $kop->addCell(3580)->addText($settings->name);
        $kop->addCell(1701)->addText('Kelas');
        $kop->addCell(1486)->addText(': '.$card->schoolClass->name);
        $kop->addRow();
        $kop->addCell(2100)->addText('Alamat', [], ['indent' => 120]);
        $kop->addCell(1356)->addText(':');
        $kop->addCell(3580)->addText($settings->address);
        $kop->addCell(1701)->addText('Semester');
        $kop->addCell(1486)->addText(': '.($card->semester->term === 'ganjil' ? '1 (Ganjil)' : '2 (Genap)'));
        $kop->addRow();
        $kop->addCell(2100)->addText('Nama Peserta Didik', [], ['indent' => 120]);
        $kop->addCell(1356)->addText(':');
        $kop->addCell(3580)->addText($student->name);
        $kop->addCell(1701)->addText('Pelajaran');
        $kop->addCell(1486)->addText(': '.$card->semester->academicYear->name);

        $nisn = $section->addTextRun(['spaceBefore' => 120]);
        $nisn->addText('Nomor Induk/NISN  : ', ['size' => 11]);
        $nisn->addText($student->nis.' / '.$student->nisn, ['size' => 11]);

        $rule = $section->addTextRun(['borderBottomSize' => 9, 'borderBottomColor' => '000000']);
        $rule->addText('');

        // ---------- Judul ----------
        $section->addTextBreak(1);
        $section->addText('PENCAPAIAN KOMPETENSI PESERTA DIDIK', ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        // ---------- A. SIKAP ----------
        $section->addText('A. SIKAP', ['bold' => true], ['spaceBefore' => 260]);
        $section->addTextBreak(1);
        $section->addText('1. Sikap Spiritual', ['bold' => true]);
        $this->wordAttitudeTable($section, $card->spiritual, $grid, $head);

        $section->addTextBreak(3);
        $section->addText('2. Sikap Sosial', ['bold' => true]);
        $this->wordAttitudeTable($section, $card->sosial, $grid, $head);

        $this->wordSignature($section, $settings->city.', '.$data['tanggal'], $card->homeroomTeacher?->name, 1);

        // ---------- B. PENGETAHUAN ----------
        $section->addPageBreak();
        $section->addText('B. PENGETAHUAN DAN KETERAMPILAN', ['bold' => true]);
        $section->addText('Kriteria Ketuntasan Minimal = '.$settings->kkm, ['bold' => true], ['spaceAfter' => 80]);
        $this->wordScoreTable($section, $data['groups'], $data['knowledge'], 'Pengetahuan', $grid, $head);
        $this->wordSignature($section, $settings->city.', '.$data['tanggal'], $card->homeroomTeacher?->name, 6);

        // ---------- Keterampilan ----------
        $section->addPageBreak();
        $section->addText('Kriteria Ketuntasan Minimal = '.$settings->kkm, ['bold' => true], ['spaceAfter' => 80]);
        $this->wordScoreTable($section, $data['groups'], $data['skills'], 'Keterampilan', $grid, $head);
        $this->wordSignature($section, $settings->city.', '.$data['tanggal'], $card->homeroomTeacher?->name, 6);

        // ---------- Halaman kegiatan ----------
        $section->addPageBreak();
        $section->addText('C. EKSTRAKURIKULER', ['bold' => true]);
        $extra = $section->addTable($grid);
        $extra->addRow(567);
        foreach ([[454, 'No'], [2835, 'Kegiatan Ekstrakurikuler'], [1701, 'Predikat'], [5215, 'Keterangan']] as $cell) {
            $extra->addCell($cell[0], $head)->addText($cell[1], ['bold' => true], ['alignment' => Jc::CENTER]);
        }
        foreach ($data['extras'] as $index => $row) {
            $extra->addRow(340);
            $extra->addCell(454)->addText((string) ($index + 1), [], ['alignment' => Jc::CENTER]);
            $extra->addCell(2835)->addText($row['name'] ?? '');
            $extra->addCell(1701)->addText($row['predikat'] ?? '', [], ['alignment' => Jc::CENTER]);
            $extra->addCell(5215)->addText($row['keterangan'] ?? '');
        }

        $section->addTextBreak(2);
        $section->addText('D. PRESTASI', ['bold' => true]);
        $achievement = $section->addTable($grid);
        $achievement->addRow(567);
        foreach ([[454, 'No'], [2835, 'Jenis Prestasi'], [6916, 'Keterangan']] as $cell) {
            $achievement->addCell($cell[0], $head)->addText($cell[1], ['bold' => true], ['alignment' => Jc::CENTER]);
        }
        foreach ($data['achievements'] as $index => $row) {
            $achievement->addRow(340);
            $achievement->addCell(454)->addText((string) ($index + 1), [], ['alignment' => Jc::CENTER]);
            $achievement->addCell(2835)->addText($row['jenis'] ?? '');
            $achievement->addCell(6916)->addText($row['keterangan'] ?? '');
        }

        $section->addTextBreak(2);
        $section->addText('E. KETIDAKHADIRAN', ['bold' => true]);
        $attendance = $section->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 0, 'alignment' => Jc::LEFT]);
        foreach ([['Sakit', $data['attendance']['sakit']], ['Izin', $data['attendance']['izin']], ['Tanpa Keterangan', $data['attendance']['alpha']]] as $row) {
            $attendance->addRow(340);
            $attendance->addCell(2529)->addText($row[0]);
            $attendance->addCell(760)->addText(':');
            $attendance->addCell(425)->addText((string) $row[1], [], ['alignment' => Jc::CENTER]);
            $attendance->addCell(1162)->addText('hari');
        }

        $section->addTextBreak(4);
        $section->addText('F. CATATAN WALI KELAS', ['bold' => true]);
        $section->addTextBreak(1);
        $section->addText($data['note'] ?: '-', ['bold' => true, 'italic' => true], ['indent' => 476]);

        $section->addTextBreak(5);
        $section->addText('G. TANGGAPAN ORANG TUA/WALI', ['bold' => true]);
        $section->addTextBreak(1);
        $section->addText($data['parent_response'] ?: '-', ['bold' => true, 'italic' => true], ['indent' => 476]);

        // ---------- Tanda tangan ----------
        $section->addTextBreak(6);
        $sig = $section->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 0, 'alignment' => Jc::LEFT]);
        $sig->addRow();
        $sig->addCell(2835)->addText('Mengetahui');
        $sig->addCell(5103)->addText('');
        $sig->addCell(1984)->addText($settings->city.', '.$data['tanggal']);
        $sig->addRow();
        $sig->addCell(2835)->addText('Orang Tua/Wali,');
        $sig->addCell(5103)->addText('');
        $sig->addCell(1984)->addText('Wali Kelas,');
        $sig->addRow(1134);
        $sig->addCell(2835)->addText('............................');
        $sig->addCell(5103)->addText('');
        $sig->addCell(1984)->addText($card->homeroomTeacher?->name ?? '-', ['bold' => true]);

        $section->addTextBreak(1);
        $section->addText('Mengetahui', [], ['alignment' => Jc::CENTER, 'indent' => -1000]);
        $section->addText('Kepala Sekolah', [], ['alignment' => Jc::CENTER, 'indent' => -1000]);
        $section->addTextBreak(2);
        $section->addText($settings->headmasterFor($card->schoolClass->jenjang) ?? '-', ['bold' => true], ['alignment' => Jc::CENTER, 'indent' => -1000]);

        $temp = tempnam(sys_get_temp_dir(), 'rapor').'.docx';
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($temp);

        return response()->download($temp, 'rapor-'.$student->nis.'.docx')->deleteFileAfterSend(true);
    }

    protected function wordAttitudeTable($section, $score, array $grid, array $head): void
    {
        $table = $section->addTable($grid);
        $table->addRow(460);
        $table->addCell(1984, $head)->addText('Predikat', ['size' => 11, 'bold' => true], ['alignment' => Jc::CENTER]);
        $table->addCell(8220, $head)->addText('Deskripsi', ['size' => 11, 'bold' => true], ['alignment' => Jc::CENTER]);
        $table->addRow(2700);
        $table->addCell(1984)->addText($score?->predikat ?? '-', ['size' => 11, 'bold' => true], ['alignment' => Jc::CENTER]);
        $table->addCell(8220)->addText($score?->deskripsi ?? '', [], ['spaceBefore' => 120]);
    }

    protected function wordSignature($section, string $place, ?string $name, int $breaks = 4): void
    {
        $section->addTextBreak($breaks);
        $section->addText($place, [], ['alignment' => Jc::RIGHT]);
        $section->addText('Wali Kelas,', [], ['alignment' => Jc::RIGHT]);
        $section->addTextBreak(3);
        $section->addText($name ?? '-', [], ['alignment' => Jc::RIGHT]);
    }

    protected function wordScoreTable($section, $groups, $scores, string $label, array $grid, array $head): void
    {
        $table = $section->addTable($grid);
        $table->addRow(340);
        $table->addCell(454, $head + ['vMerge' => 'restart'])->addText('No', ['bold' => true], ['alignment' => Jc::CENTER]);
        $table->addCell(2268, $head + ['vMerge' => 'restart'])->addText('Mata Pelajaran', ['bold' => true], ['alignment' => Jc::CENTER]);
        $table->addCell(7484, $head + ['gridSpan' => 3])->addText($label, ['bold' => true], ['alignment' => Jc::CENTER]);
        $table->addRow(480);
        $table->addCell(454, ['vMerge' => 'continue']);
        $table->addCell(2268, ['vMerge' => 'continue']);
        $table->addCell(680, $head)->addText('Nilai', ['size' => 9, 'bold' => true], ['alignment' => Jc::CENTER]);
        $table->addCell(794, $head)->addText('Predikat', ['size' => 9, 'bold' => true], ['alignment' => Jc::CENTER]);
        $table->addCell(6010, $head)->addText('Deskripsi', ['size' => 9, 'bold' => true], ['alignment' => Jc::CENTER]);

        foreach ($groups as $group => $subjects) {
            $table->addRow(400);
            $table->addCell(10204, ['gridSpan' => 5])->addText('Kelompok '.$group, ['bold' => true], ['spaceBefore' => 60]);
            foreach ($subjects as $index => $subject) {
                $score = $scores->get($subject->id);
                $table->addRow();
                $table->addCell(454)->addText((string) ($index + 1), ['size' => 9], ['alignment' => Jc::CENTER]);
                $table->addCell(2268)->addText($subject->name, ['size' => 9]);
                $table->addCell(680)->addText($score?->score !== null ? (string) (int) $score->score : '', ['size' => 9], ['alignment' => Jc::CENTER]);
                $table->addCell(794)->addText($score?->predikat ?? '', ['size' => 9], ['alignment' => Jc::CENTER]);
                $table->addCell(6010)->addText($score?->deskripsi ?? '', ['size' => 8]);
            }
        }
    }

    public function approve(Request $request, ReportCard $report)
    {
        abort_unless($request->user()->isHeadmaster() || $request->user()->isAdmin(), 403);

        $report->update([
            'status' => 'disahkan',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Rapor '.$report->student->name.' disahkan.');
    }

    public function unapprove(Request $request, ReportCard $report)
    {
        abort_unless($request->user()->isHeadmaster() || $request->user()->isAdmin(), 403);

        $report->update(['status' => 'lengkap', 'approved_by' => null, 'approved_at' => null]);

        return back()->with('success', 'Pengesahan rapor dibuka.');
    }

    public function bulkApprove(Request $request, SchoolClass $schoolClass)
    {
        abort_unless($request->user()->isHeadmaster() || $request->user()->isAdmin(), 403);

        $semester = Semester::active();
        $count = ReportCard::where('class_id', $schoolClass->id)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->where('status', 'lengkap')
            ->update([
                'status' => 'disahkan',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

        return back()->with('success', $count.' rapor disahkan.');
    }

    public function generate(Request $request)
    {
        $data = $request->validate(['class_id' => ['required', 'exists:classes,id']]);
        $class = SchoolClass::findOrFail($data['class_id']);
        $this->authorizeClass($request, $class);

        $semester = Semester::active();
        abort_unless($semester, 400, 'Belum ada semester aktif.');

        $service = GradeService::make();
        $count = 0;
        foreach ($class->students as $student) {
            $service->ensureCard($student, $semester);
            $count++;
        }

        return back()->with('success', $count.' rapor siswa disiapkan untuk '.$semester->label.'.');
    }

    protected function authorizeClass(Request $request, SchoolClass $class): void
    {
        $user = $request->user();
        if ($user->isHomeroom()) {
            abort_unless($class->homeroom_teacher_id === $user->teacher?->id, 403, 'Bukan kelas Anda.');
        }
    }

    protected function authorizeCard(Request $request, ReportCard $card): void
    {
        $user = $request->user();
        if ($user->isHomeroom()) {
            abort_unless($card->class_id === $user->teacher?->classes()->value('id'), 403, 'Rapor ini bukan untuk kelas Anda.');
        }
    }

    protected function printData(ReportCard $card): array
    {
        $card->load([
            'student', 'schoolClass', 'semester.academicYear', 'homeroomTeacher',
            'attitudes', 'knowledgeScores', 'skillScores', 'extracurriculars',
            'achievements', 'attendance', 'homeroomNote', 'parentResponse', 'template',
        ]);

        $service = GradeService::make();
        $subjects = $service->subjectsFor($card)->groupBy('group_name');
        $settings = SchoolSetting::current();
        $sections = $card->template?->sectionsOr() ?? \App\Models\ReportTemplate::DEFAULT_SECTIONS;

        $extras = $card->extracurriculars->map(fn ($row) => [
            'name' => $row->name, 'predikat' => $row->predikat, 'keterangan' => $row->keterangan,
        ])->values()->all();
        while (count($extras) < 2) {
            $extras[] = ['name' => '', 'predikat' => '', 'keterangan' => ''];
        }

        $achievements = $card->achievements->map(fn ($row) => [
            'jenis' => $row->jenis, 'keterangan' => $row->keterangan,
        ])->values()->all();
        while (count($achievements) < 2) {
            $achievements[] = ['jenis' => '', 'keterangan' => ''];
        }

        return [
            'card' => $card,
            'settings' => $settings,
            'groups' => $subjects,
            'knowledge' => $card->knowledgeScores->keyBy('subject_id'),
            'skills' => $card->skillScores->keyBy('subject_id'),
            'sections' => $sections,
            'extras' => $extras,
            'achievements' => $achievements,
            'attendance' => [
                'sakit' => $card->attendance->sakit ?? 0,
                'izin' => $card->attendance->izin ?? 0,
                'alpha' => $card->attendance->alpha ?? 0,
            ],
            'note' => $card->homeroomNote?->note,
            'parent_response' => $card->parentResponse?->response,
            'tanggal' => Tanggal::format($card->approved_at ?? now(), true),
            'ranking_enabled' => $settings->ranking_enabled,
        ];
    }
}

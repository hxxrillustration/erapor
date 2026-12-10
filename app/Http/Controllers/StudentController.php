<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $classes = SchoolClass::orderBy('level');

        if ($user->isHomeroom()) {
            $classes->where('homeroom_teacher_id', $user->teacher?->id);
        }
        $classes = $classes->get();

        $students = Student::with('schoolClass')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->input('q').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('nis', 'like', $term)->orWhere('nisn', 'like', $term));
            })
            ->when($request->filled('class_id'), fn ($query) => $query->where('class_id', $request->input('class_id')))
            ->when($user->isHomeroom(), fn ($query) => $query->whereIn('class_id', $classes->pluck('id')))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('students.index', compact('students', 'classes'));
    }

    public function create(Request $request)
    {
        $classes = $this->allowedClasses($request);

        if ($classes->isEmpty()) {
            return redirect()->route('students.index')
                ->with('error', 'Anda belum ditetapkan sebagai wali kelas. Hubungi admin untuk menambah siswa.');
        }

        return view('students.form', ['student' => new Student(), 'classes' => $classes]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if (! $this->allowedClasses($request)->pluck('id')->contains((int) $data['class_id'])) {
            abort(403, 'Anda hanya dapat menambah siswa pada kelas yang Anda ampu.');
        }

        Student::create($data);

        return redirect()->route('students.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    /**
     * Kelas yang boleh dipakai pengguna: admin semua kelas, wali kelas hanya kelasnya.
     */
    protected function allowedClasses(Request $request)
    {
        $user = $request->user();
        $classes = SchoolClass::orderBy('level');

        if ($user->isHomeroom()) {
            $classes->where('homeroom_teacher_id', $user->teacher?->id);
        }

        return $classes->get();
    }

    public function edit(Student $student)
    {
        $classes = SchoolClass::orderBy('level')->get();

        return view('students.form', compact('student', 'classes'));
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validated($request, $student->id));

        return redirect()->route('students.index')->with('success', 'Data siswa diperbarui.');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return back()->with('success', 'Siswa dihapus.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($ignoreId)],
            'nisn' => ['nullable', 'string', 'max:30'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'parent_name' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'class_id' => ['required', 'exists:classes,id'],
        ]);
    }

    public function importForm()
    {
        return view('students.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        $sheet = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        $classes = SchoolClass::all();
        $imported = 0;
        $skipped = [];

        foreach ($rows as $index => $row) {
            if ($index === 0 || collect($row)->filter()->isEmpty()) {
                continue;
            }

            $name = trim((string) ($row[0] ?? ''));
            $nis = trim((string) ($row[1] ?? ''));

            if ($name === '' || $nis === '') {
                $skipped[] = 'Baris '.($index + 1).' tidak memiliki nama/NIS.';
                continue;
            }

            if (Student::where('nis', $nis)->exists()) {
                $skipped[] = 'Baris '.($index + 1).': NIS '.$nis.' sudah ada.';
                continue;
            }

            if (! empty($row[6]) && ! $request->filled('class_id')) {
                $className = trim((string) $row[8] ?? '');
                $class = $classes->firstWhere('name', $className);
            } else {
                $class = $classes->firstWhere('id', (int) $request->input('class_id'));
            }

            if (! $class) {
                $skipped[] = 'Baris '.($index + 1).': kelas tidak ditemukan.';
                continue;
            }

            $birthDate = $row[6] ?? null;
            if (is_numeric($birthDate)) {
                $birthDate = ExcelDate::excelToDateTimeObject((float) $birthDate)->format('Y-m-d');
            } elseif ($birthDate) {
                $birthDate = date('Y-m-d', strtotime((string) $birthDate));
            }

            Student::create([
                'name' => $name,
                'nis' => $nis,
                'nisn' => trim((string) ($row[2] ?? '')),
                'gender' => strtoupper(trim((string) ($row[3] ?? 'L'))) === 'P' ? 'P' : 'L',
                'birth_place' => trim((string) ($row[4] ?? '')),
                'birth_date' => $birthDate,
                'parent_name' => trim((string) ($row[5] ?? '')),
                'address' => trim((string) ($row[7] ?? '')),
                'class_id' => $class->id,
            ]);
            $imported++;
        }

        return redirect()->route('students.index')
            ->with('success', $imported.' siswa berhasil diimpor.')
            ->with('import_skipped', $skipped);
    }

    public function export(Request $request)
    {
        $user = $request->user();
        $students = Student::with('schoolClass')
            ->when($user->isHomeroom(), fn ($q) => $q->where('class_id', $user->teacher?->classes()->value('id')))
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->input('class_id')))
            ->orderBy('name')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Nama', 'NIS', 'NISN', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Orang Tua', 'Alamat', 'Kelas'], null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);

        $row = 2;
        foreach ($students as $student) {
            $sheet->fromArray([
                $student->name, $student->nis, $student->nisn, $student->gender,
                $student->birth_place, optional($student->birth_date)->format('Y-m-d'),
                $student->parent_name, $student->address, $student->schoolClass?->name,
            ], null, 'A'.$row);
            $row++;
        }

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'data-siswa-'.date('Ymd-His').'.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function template()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Nama', 'NIS', 'NISN', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Orang Tua', 'Alamat', 'Kelas'],
            ['Contoh Siswa', '2001', '0070002001', 'L', 'Medan', '2012-01-15', 'Bapak Contoh', 'Jl. Pasundan No. 1', 'Kelas 1'],
        ], null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'template-import-siswa.xlsx');
    }
}

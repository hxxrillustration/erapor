<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicController extends Controller
{
    public function index()
    {
        $years = AcademicYear::with('semesters')->orderByDesc('name')->get();

        return view('academic.index', compact('years'));
    }

    public function storeYear(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', 'unique:academic_years,name'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        AcademicYear::create($data);

        return back()->with('success', 'Tahun ajaran ditambahkan.');
    }

    public function updateYear(Request $request, AcademicYear $year)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('academic_years', 'name')->ignore($year->id)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $year->update($data);

        return back()->with('success', 'Tahun ajaran diperbarui.');
    }

    public function activateYear(AcademicYear $year)
    {
        DB::transaction(function () use ($year) {
            AcademicYear::query()->update(['is_active' => false]);
            $year->update(['is_active' => true]);
        });

        return back()->with('success', 'Tahun ajaran aktif: '.$year->name);
    }

    public function destroyYear(AcademicYear $year)
    {
        if ($year->semesters()->exists()) {
            return back()->with('error', 'Tahun ajaran memiliki semester dan rapor. Tidak dapat dihapus.');
        }
        $year->delete();

        return back()->with('success', 'Tahun ajaran dihapus.');
    }

    public function storeSemester(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'term' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);

        Semester::create([
            'academic_year_id' => $data['academic_year_id'],
            'term' => $data['term'],
            'name' => $data['term'] === 'ganjil' ? 'Semester 1 (Ganjil)' : 'Semester 2 (Genap)',
            'is_active' => false,
        ]);

        return back()->with('success', 'Semester ditambahkan.');
    }

    public function activateSemester(Semester $semester)
    {
        DB::transaction(function () use ($semester) {
            Semester::query()->update(['is_active' => false]);
            $semester->update(['is_active' => true]);
            AcademicYear::query()->update(['is_active' => false]);
            $semester->academicYear?->update(['is_active' => true]);
        });

        return back()->with('success', 'Semester aktif: '.$semester->label);
    }

    public function destroySemester(Semester $semester)
    {
        if ($semester->report_cards_count ?? false) {
            return back()->with('error', 'Semester memiliki rapor.');
        }
        $semester->delete();

        return back()->with('success', 'Semester dihapus.');
    }
}

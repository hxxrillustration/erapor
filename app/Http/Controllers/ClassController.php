<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    public function index()
    {
        $classes = SchoolClass::with('homeroomTeacher', 'academicYear')
            ->withCount('students')
            ->orderBy('level')
            ->get();
        $teachers = Teacher::orderBy('name')->get();
        $years = AcademicYear::orderByDesc('name')->get();

        return view('classes.index', compact('classes', 'teachers', 'years'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'level' => ['required', 'integer', 'between:1,9'],
            'jenjang' => ['required', Rule::in(['SD', 'SMP'])],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
        ]);

        SchoolClass::create($data);

        return back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, SchoolClass $schoolClass)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
        ]);

        $schoolClass->update($data);

        return back()->with('success', 'Data kelas diperbarui.');
    }

    public function destroy(SchoolClass $schoolClass)
    {
        if ($schoolClass->students()->exists()) {
            return back()->with('error', 'Kelas masih memiliki siswa. Pindahkan siswa terlebih dahulu.');
        }

        $schoolClass->delete();

        return back()->with('success', 'Kelas dihapus.');
    }
}

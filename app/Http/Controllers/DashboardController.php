<?php

namespace App\Http\Controllers;

use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $semester = Semester::active();
        $year = $semester?->academicYear;
        $classes = SchoolClass::with('homeroomTeacher')->orderBy('level')->get();

        if ($user->isHomeroom()) {
            $teacher = $user->teacher;
            $own = $classes->where('homeroom_teacher_id', $teacher?->id);
            $classIds = $own->pluck('id');

            $cards = ReportCard::whereIn('class_id', $classIds)
                ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->get();

            $studentCount = Student::whereIn('class_id', $classIds)->count();
            $done = $cards->whereIn('status', ['lengkap', 'disahkan'])->count();

            return view('dashboard', compact('user', 'semester', 'year')
                + [
                    'classes' => $own,
                    'students' => Student::whereIn('class_id', $classIds)->orderBy('name')->get(),
                    'stats' => [
                        'students' => $studentCount,
                        'done' => $done,
                        'incomplete' => max($studentCount - $done, 0),
                    ],
                    'cards' => $cards->keyBy('student_id'),
                    'chartLabels' => $own->pluck('name'),
                    'chartValues' => [$studentCount ? round($done / $studentCount * 100) : 0],
                ]);
        }

        $cards = ReportCard::when($semester, fn ($q) => $q->where('semester_id', $semester->id))->get();
        $totalStudents = Student::count();
        $done = $cards->whereIn('status', ['lengkap', 'disahkan'])->count();

        $chartLabels = [];
        $chartValues = [];
        $perClass = [];

        foreach ($classes as $class) {
            $classCards = $cards->where('class_id', $class->id);
            $total = Student::where('class_id', $class->id)->count();
            $finished = $classCards->whereIn('status', ['lengkap', 'disahkan'])->count();

            $chartLabels[] = $class->name;
            $chartValues[] = $total ? round($finished / $total * 100) : 0;
            $perClass[] = [
                'class' => $class,
                'students' => $total,
                'done' => $finished,
                'progress' => $total ? round($finished / $total * 100) : 0,
                'status' => $classCards->count() ? 'Berjalan' : 'Belum dimulai',
            ];
        }

        return view('dashboard', compact('user', 'semester', 'year', 'chartLabels', 'chartValues', 'perClass') + [
            'stats' => [
                'students' => $totalStudents,
                'classes' => $classes->count(),
                'teachers' => Teacher::count(),
                'subjects' => Subject::count(),
                'done' => $done,
                'incomplete' => max($totalStudents - $done, 0),
                'progress' => $totalStudents ? round($done / $totalStudents * 100) : 0,
            ],
        ]);
    }
}

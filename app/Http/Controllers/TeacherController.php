<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index()
    {
        $teachers = Teacher::with(['user', 'classes'])->orderBy('name')->get();
        $classes = SchoolClass::orderBy('level')->get();

        return view('teachers.index', compact('teachers', 'classes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'nip' => ['nullable', 'string', 'max:30'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['username'].'@erapor.local',
                'password' => $data['password'],
                'role_id' => Role::where('slug', 'wali_kelas')->value('id'),
                'must_change_password' => true,
            ]);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'nip' => $data['nip'] ?? null,
            ]);

            if (! empty($data['class_id'])) {
                SchoolClass::where('id', $data['class_id'])->update(['homeroom_teacher_id' => $teacher->id]);
            }
        });

        return back()->with('success', 'Akun wali kelas dibuat.');
    }

    public function update(Request $request, Teacher $teacher)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($teacher->user_id)],
            'nip' => ['nullable', 'string', 'max:30'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        DB::transaction(function () use ($data, $teacher) {
            $teacher->update(['name' => $data['name'], 'nip' => $data['nip'] ?? null]);
            $teacher->user?->update(['name' => $data['name'], 'username' => $data['username']]);

            SchoolClass::where('homeroom_teacher_id', $teacher->id)->update(['homeroom_teacher_id' => null]);
            if (! empty($data['class_id'])) {
                SchoolClass::where('id', $data['class_id'])->update(['homeroom_teacher_id' => $teacher->id]);
            }
        });

        return back()->with('success', 'Data wali kelas diperbarui.');
    }

    public function resetPassword(Teacher $teacher)
    {
        $level = $teacher->classes()->value('level');
        $default = $level ? (($level <= 6) ? 'guru'.$level : 'smp'.($level - 6)) : 'guru123';

        $teacher->user?->update(['password' => $default, 'must_change_password' => true]);

        return back()->with('success', 'Password '.$teacher->name.' direset menjadi: '.$default);
    }

    public function destroy(Teacher $teacher)
    {
        DB::transaction(function () use ($teacher) {
            SchoolClass::where('homeroom_teacher_id', $teacher->id)->update(['homeroom_teacher_id' => null]);
            $user = $teacher->user;
            $teacher->delete();
            $user?->delete();
        });

        return back()->with('success', 'Akun wali kelas dihapus.');
    }
}

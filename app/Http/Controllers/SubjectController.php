<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $level = (int) $request->input('level', 9);
        $subjects = Subject::where('level', $level)->orderBy('group_name')->orderBy('sort')->orderBy('name')->get();

        return view('subjects.index', compact('subjects', 'level'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'group_name' => ['required', Rule::in(['A', 'B'])],
            'level' => ['required', 'integer', 'between:1,9'],
            'kkm' => ['nullable', 'integer', 'between:0,100'],
            'competency' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]);

        Subject::create($data + ['sort' => $data['sort'] ?? 0]);

        return back()->with('success', 'Mata pelajaran ditambahkan.');
    }

    public function update(Request $request, Subject $subject)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'group_name' => ['required', Rule::in(['A', 'B'])],
            'kkm' => ['nullable', 'integer', 'between:0,100'],
            'competency' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]);

        $subject->update($data);

        return back()->with('success', 'Mata pelajaran diperbarui.');
    }

    public function destroy(Subject $subject)
    {
        $subject->delete();

        return back()->with('success', 'Mata pelajaran dihapus.');
    }
}

@extends('layouts.app')

@section('title', 'Manajemen Kelas')
@section('subtitle', 'Kelas 1 SD sampai kelas 9 SMP')

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-title mb-3">Tambah Kelas</div>
                <form method="POST" action="{{ route('classes.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Nama kelas</label>
                        <input class="form-control" name="name" placeholder="Kelas 1" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Tingkat</label>
                            <select class="form-select" name="level" required>
                                @for ($i = 1; $i <= 9; $i++)
                                    <option value="{{ $i }}">{{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jenjang</label>
                            <select class="form-select" name="jenjang" required>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2 mt-2">
                        <label class="form-label">Wali kelas</label>
                        <select class="form-select" name="homeroom_teacher_id">
                            <option value="">- Belum ditentukan -</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tahun ajaran</label>
                        <select class="form-select" name="academic_year_id">
                            @foreach ($years as $year)
                                <option value="{{ $year->id }}" @selected($year->is_active)>{{ $year->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-brand w-100" type="submit"><i class="bi bi-plus-lg me-1"></i> Tambah Kelas</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="panel">
                <div class="panel-title mb-3">Daftar Kelas</div>
                <div class="table-responsive">
                    <table class="table table-modern align-middle">
                        <thead>
                            <tr><th>Kelas</th><th>Wali Kelas</th><th>Siswa</th><th>Tahun</th><th style="width:34%">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($classes as $class)
                                <tr>
                                    <td>
                                        <form method="POST" action="{{ route('classes.update', $class) }}" id="class-{{ $class->id }}" class="d-flex gap-1">
                                            @csrf @method('PUT')
                                            <input class="form-control form-control-sm" name="name" value="{{ $class->name }}" style="max-width:110px">
                                            <select class="form-select form-select-sm" name="homeroom_teacher_id" style="max-width:170px">
                                                <option value="">- Tanpa wali -</option>
                                                @foreach ($teachers as $teacher)
                                                    <option value="{{ $teacher->id }}" @selected($class->homeroom_teacher_id == $teacher->id)>{{ $teacher->name }}</option>
                                                @endforeach
                                            </select>
                                            <select class="form-select form-select-sm" name="academic_year_id" style="max-width:120px">
                                                @foreach ($years as $year)
                                                    <option value="{{ $year->id }}" @selected($class->academic_year_id == $year->id)>{{ $year->name }}</option>
                                                @endforeach
                                            </select>
                                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-save"></i></button>
                                        </form>
                                    </td>
                                    <td>{{ $class->homeroomTeacher?->name ?? '-' }}</td>
                                    <td><span class="badge-soft bg-soft-cyan">{{ $class->students_count }}</span></td>
                                    <td>{{ $class->academicYear?->name ?? '-' }}</td>
                                    <td class="text-nowrap">
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.index', ['class_id' => $class->id]) }}"><i class="bi bi-file-earmark-text"></i> Rapor</a>
                                        <form method="POST" action="{{ route('classes.destroy', $class) }}" class="d-inline" data-confirm="Hapus {{ $class->name }}?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

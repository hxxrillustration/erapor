@extends('layouts.app')

@section('title', $student->exists ? 'Edit Siswa' : 'Tambah Siswa')
@section('subtitle', 'Data identitas siswa')

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="panel">
                <form method="POST" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}">
                    @csrf
                    @if ($student->exists) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama lengkap</label>
                            <input class="form-control" name="name" value="{{ old('name', $student->name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kelas</label>
                            <select class="form-select" name="class_id" required>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" @selected(old('class_id', $student->class_id) == $class->id)>{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NIS</label>
                            <input class="form-control" name="nis" value="{{ old('nis', $student->nis) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NISN</label>
                            <input class="form-control" name="nisn" value="{{ old('nisn', $student->nisn) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis kelamin</label>
                            <select class="form-select" name="gender">
                                <option value="L" @selected(old('gender', $student->gender) === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender', $student->gender) === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tempat lahir</label>
                            <input class="form-control" name="birth_place" value="{{ old('birth_place', $student->birth_place) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal lahir</label>
                            <input class="form-control" type="date" name="birth_date" value="{{ old('birth_date', $student->birth_date?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama orang tua/wali</label>
                            <input class="form-control" name="parent_name" value="{{ old('parent_name', $student->parent_name) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Alamat</label>
                            <input class="form-control" name="address" value="{{ old('address', $student->address) }}">
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-brand" type="submit"><i class="bi bi-save me-1"></i> Simpan</button>
                        <a class="btn btn-outline-secondary" href="{{ route('students.index') }}">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

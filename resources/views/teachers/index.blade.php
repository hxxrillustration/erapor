@extends('layouts.app')

@section('title', 'Akun Wali Kelas')
@section('subtitle', 'Kelola akun dan kelas tanggung jawab')

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-title mb-3">Tambah Wali Kelas</div>
                <form method="POST" action="{{ route('teachers.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Nama lengkap</label>
                        <input class="form-control" name="name" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Username</label>
                        <input class="form-control" name="username" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Password awal</label>
                        <input class="form-control" name="password" required minlength="6">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">NIP</label>
                        <input class="form-control" name="nip">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kelas tanggung jawab</label>
                        <select class="form-select" name="class_id">
                            <option value="">- Belum ditentukan -</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-brand w-100" type="submit"><i class="bi bi-person-plus me-1"></i> Buat Akun</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="panel">
                <div class="panel-title mb-3">Daftar Wali Kelas</div>
                <div class="table-responsive">
                    <table class="table table-modern align-middle">
                        <thead><tr><th>Nama</th><th>Username</th><th>Kelas</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($teachers as $teacher)
                                <tr>
                                    <td>
                                        <form method="POST" action="{{ route('teachers.update', $teacher) }}" id="teacher-{{ $teacher->id }}" class="d-flex gap-1 flex-wrap">
                                            @csrf @method('PUT')
                                            <input class="form-control form-control-sm" name="name" value="{{ $teacher->name }}" style="max-width:150px">
                                            <input class="form-control form-control-sm" name="username" value="{{ $teacher->user?->username }}" style="max-width:120px">
                                            <input class="form-control form-control-sm" name="nip" value="{{ $teacher->nip }}" placeholder="NIP" style="max-width:120px">
                                            <select class="form-select form-select-sm" name="class_id" style="max-width:110px">
                                                <option value="">-</option>
                                                @foreach ($classes as $class)
                                                    <option value="{{ $class->id }}" @selected($teacher->classes->contains('id', $class->id))>{{ $class->name }}</option>
                                                @endforeach
                                            </select>
                                    </td>
                                    <td>{{ $teacher->user?->username ?? '-' }}</td>
                                    <td>{{ $teacher->classes->pluck('name')->join(', ') ?: '-' }}</td>
                                    <td class="text-nowrap text-end">
                                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-save"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('teachers.reset', $teacher) }}" class="d-inline" data-confirm="Reset password {{ $teacher->name }} ke password awal?">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-warning" type="submit" title="Reset password"><i class="bi bi-key"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('teachers.destroy', $teacher) }}" class="d-inline" data-confirm="Hapus akun {{ $teacher->name }}?">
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

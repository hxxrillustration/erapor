@extends('layouts.app')

@section('title', 'Data Siswa')
@section('subtitle', 'Pencarian, filter kelas, impor dan ekspor Excel')

@section('content')
    @if (session('import_skipped'))
        <div class="alert alert-warning">
            <strong>Sebagian baris dilewati:</strong>
            <ul class="mb-0">@foreach (session('import_skipped') as $note)<li>{{ $note }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="panel mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <form class="d-flex flex-wrap gap-2 align-items-center" method="GET" action="{{ route('students.index') }}">
                <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIS, atau NISN" style="max-width:260px">
                <select class="form-select" name="class_id" style="max-width:170px">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
                @if (request()->hasAny(['q', 'class_id']))
                    <a class="btn btn-outline-secondary" href="{{ route('students.index') }}">Reset</a>
                @endif
            </form>

            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-success btn-sm" href="{{ route('students.export', request()->only(['class_id'])) }}"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
                @if (auth()->user()->isAdmin())
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('students.template') }}"><i class="bi bi-download me-1"></i> Template</a>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('students.import') }}"><i class="bi bi-upload me-1"></i> Import</a>
                @endif
                @if (auth()->user()->isAdmin() || auth()->user()->isHomeroom())
                    <a class="btn btn-brand btn-sm" href="{{ route('students.create') }}"><i class="bi bi-plus-lg me-1"></i> Tambah Siswa</a>
                @endif
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>Nama</th><th>NIS / NISN</th><th>JK</th><th>Kelas</th>
                        <th>Tempat, Tanggal Lahir</th><th>Orang Tua</th>
                        @if (auth()->user()->isAdmin())<th class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td class="fw-semibold">{{ $student->name }}</td>
                            <td>{{ $student->nis }}<br><small class="text-muted">{{ $student->nisn ?: '-' }}</small></td>
                            <td>{{ $student->gender }}</td>
                            <td><span class="badge-soft bg-soft-indigo">{{ $student->schoolClass?->name }}</span></td>
                            <td>{{ $student->birth_place ?: '-' }}, {{ $student->birth_date?->translatedFormat('d F Y') ?? '-' }}</td>
                            <td>{{ $student->parent_name ?: '-' }}</td>
                            @if (auth()->user()->isAdmin())
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('students.edit', $student) }}"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('students.destroy', $student) }}" class="d-inline" data-confirm="Hapus {{ $student->name }} beserta rapornya?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $students->links() }}</div>
    </div>
@endsection

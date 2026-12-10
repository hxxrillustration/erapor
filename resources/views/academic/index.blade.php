@extends('layouts.app')

@section('title', 'Tahun Ajaran &amp; Semester')
@section('subtitle', 'Arsip rapor tersimpan per tahun ajaran dan semester')

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-title mb-3">Tambah Tahun Ajaran</div>
                <form method="POST" action="{{ route('academic.years.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Nama</label>
                        <input class="form-control" name="name" placeholder="2026/2027" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Mulai</label>
                            <input class="form-control" type="date" name="start_date">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Selesai</label>
                            <input class="form-control" type="date" name="end_date">
                        </div>
                    </div>
                    <button class="btn btn-brand w-100 mt-3" type="submit"><i class="bi bi-plus-lg me-1"></i> Simpan</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            @foreach ($years as $year)
                <div class="panel mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="panel-title">
                                {{ $year->name }}
                                @if ($year->is_active)
                                    <span class="badge-soft bg-soft-green ms-1">Aktif</span>
                                @endif
                            </div>
                            <div class="panel-subtitle">
                                {{ $year->start_date?->translatedFormat('d M Y') ?? '-' }} s.d. {{ $year->end_date?->translatedFormat('d M Y') ?? '-' }}
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            @unless ($year->is_active)
                                <form method="POST" action="{{ route('academic.years.activate', $year) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-check2 me-1"></i> Aktifkan</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('academic.years.destroy', $year) }}" data-confirm="Hapus tahun ajaran {{ $year->name }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive mt-3">
                        <table class="table table-modern align-middle">
                            <thead><tr><th>Semester</th><th>Rapor</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody>
                                @foreach ($year->semesters as $semester)
                                    <tr>
                                        <td class="fw-semibold">{{ $semester->name }}</td>
                                        <td>{{ $semester->reportCards()->count() }} rapor</td>
                                        <td>
                                            @if ($semester->is_active)
                                                <span class="badge-soft bg-soft-green">Aktif</span>
                                            @else
                                                <span class="badge-soft bg-soft-amber">Arsip</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @unless ($semester->is_active)
                                                <form method="POST" action="{{ route('academic.semesters.activate', $semester) }}" class="d-inline">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-primary" type="submit">Aktifkan</button>
                                                </form>
                                            @endunless
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.index', ['semester_id' => $semester->id]) }}">Buka</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <form method="POST" action="{{ route('academic.semesters.store') }}" class="row g-2 mt-1">
                        @csrf
                        <input type="hidden" name="academic_year_id" value="{{ $year->id }}">
                        <div class="col-8">
                            <select class="form-select form-select-sm" name="term">
                                <option value="ganjil">Semester 1 (Ganjil)</option>
                                <option value="genap">Semester 2 (Genap)</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <button class="btn btn-sm btn-outline-primary w-100" type="submit"><i class="bi bi-plus-lg me-1"></i> Semester</button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection

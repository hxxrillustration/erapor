@extends('layouts.app')

@section('title', 'Mata Pelajaran')
@section('subtitle', 'Template mata pelajaran per tingkat kelas')

@section('content')
    <div class="panel mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="text-muted me-2" style="font-size:13px">Pilih tingkat:</span>
            @for ($i = 1; $i <= 9; $i++)
                <a href="{{ route('subjects.index', ['level' => $i]) }}"
                   class="btn btn-sm {{ $level === $i ? 'btn-brand' : 'btn-outline-secondary' }}">{{ $i }}</a>
            @endfor
            <span class="ms-auto badge-soft bg-soft-indigo">{{ $subjects->count() }} mata pelajaran · Kelas {{ $level }}</span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-title mb-3">Tambah Mata Pelajaran</div>
                <form method="POST" action="{{ route('subjects.store') }}">
                    @csrf
                    <input type="hidden" name="level" value="{{ $level }}">
                    <div class="mb-2">
                        <label class="form-label">Nama</label>
                        <input class="form-control" name="name" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Kelompok</label>
                            <select class="form-select" name="group_name">
                                <option value="A">Kelompok A</option>
                                <option value="B">Kelompok B</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">KKM</label>
                            <input class="form-control" type="number" name="kkm" placeholder="70" min="0" max="100">
                        </div>
                    </div>
                    <div class="mb-2 mt-2">
                        <label class="form-label">Kompetensi (untuk deskripsi otomatis)</label>
                        <textarea class="form-control" name="competency" rows="2" placeholder="mis. menggeneralisasi barisan bilangan"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Urutan</label>
                        <input class="form-control" type="number" name="sort" value="{{ $subjects->count() + 1 }}" min="0">
                    </div>
                    <button class="btn btn-brand w-100" type="submit"><i class="bi bi-plus-lg me-1"></i> Tambah</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="panel">
                <div class="panel-title mb-3">Mata Pelajaran Kelas {{ $level }}</div>
                <div class="table-responsive">
                    <table class="table table-modern align-middle">
                        <thead>
                            <tr><th>Kelompok</th><th>Mata Pelajaran</th><th>KKM</th><th>Kompetensi</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($subjects as $subject)
                                <tr>
                                    <td><span class="badge-soft bg-soft-{{ $subject->group_name === 'A' ? 'indigo' : 'cyan' }}">A{{ $subject->group_name }}</span></td>
                                    <td>
                                        <form method="POST" action="{{ route('subjects.update', $subject) }}" id="subject-{{ $subject->id }}">
                                            @csrf @method('PUT')
                                            <input class="form-control form-control-sm" name="name" value="{{ $subject->name }}">
                                    </td>
                                    <td style="width:80px">
                                        <input class="form-control form-control-sm" type="number" name="kkm" value="{{ $subject->kkm }}" min="0" max="100">
                                        <input type="hidden" name="group_name" value="{{ $subject->group_name }}">
                                        <input type="hidden" name="sort" value="{{ $subject->sort }}">
                                    </td>
                                    <td>
                                        <textarea class="form-control form-control-sm" name="competency" rows="2">{{ $subject->competency }}</textarea>
                                    </td>
                                    <td class="text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-save"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('subjects.destroy', $subject) }}" class="d-inline" data-confirm="Hapus mata pelajaran {{ $subject->name }}? Nilai rapor terkait juga terhapus.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            @if ($subjects->isEmpty())
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada mata pelajaran untuk kelas ini.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

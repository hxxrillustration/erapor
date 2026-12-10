@extends('layouts.app')

@section('title', 'Pengisian Rapor')
@section('subtitle', $semester ? $semester->label.' · '.$semester->academicYear?->name : 'Belum ada semester aktif')

@section('content')
    <div class="panel mb-3">
        <form class="row g-2 align-items-end" method="GET" action="{{ route('reports.index') }}">
            <div class="col-md-4">
                <label class="form-label">Kelas</label>
                <select class="form-select" name="class_id" onchange="this.form.submit()">
                    @foreach ($classes as $item)
                        <option value="{{ $item->id }}" @selected($class && $class->id === $item->id)>
                            {{ $item->name }} — {{ $item->homeroomTeacher?->name ?? 'tanpa wali' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Semester</label>
                <select class="form-select" name="semester_id" onchange="this.form.submit()">
                    @foreach ($semesters as $item)
                        <option value="{{ $item->id }}" @selected($semester && $semester->id === $item->id)>{{ $item->name }} ({{ $item->academicYear?->name }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                @if ($class)
                    <a class="btn btn-outline-secondary" href="{{ route('reports.index', ['class_id' => $class->id, 'semester_id' => $semester?->id]) }}"><i class="bi bi-arrow-clockwise"></i></a>
                    @if ($user->isHeadmaster())
                        <form method="POST" action="{{ route('reports.approve-class', $class) }}" data-confirm="Sahkan semua rapor yang sudah lengkap di {{ $class->name }}?">
                            @csrf
                            <button class="btn btn-brand" type="submit"><i class="bi bi-patch-check me-1"></i> Sahkan Semua Lengkap</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('reports.generate') }}">
                            @csrf
                            <input type="hidden" name="class_id" value="{{ $class->id }}">
                            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-magic me-1"></i> Siapkan Rapor Kelas</button>
                        </form>
                    @endif
                @endif
            </div>
        </form>
    </div>

    @if ($class)
        <div class="row g-3 mb-3">
            <div class="col-6 col-lg-3">
                <div class="card-stat">
                    <div class="label mb-1">Total siswa</div>
                    <div class="value">{{ $stats['total'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-stat">
                    <div class="label mb-1">Sudah lengkap</div>
                    <div class="value text-success">{{ $stats['done'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-stat">
                    <div class="label mb-1">Sedang dikerjakan</div>
                    <div class="value text-warning">{{ $stats['draft'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-stat">
                    <div class="label mb-1">Belum diisi</div>
                    <div class="value text-secondary">{{ $stats['empty'] }}</div>
                </div>
            </div>
        </div>
    @endif

    <div class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <div class="panel-title">Daftar Rapor {{ $class?->name }}</div>
                <div class="panel-subtitle">Progres pengisian {{ $stats['progress'] }}%</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="progress" style="width:160px"><div class="progress-bar bg-success" style="width: {{ $stats['progress'] }}%"></div></div>
                <span class="badge-soft bg-soft-green">{{ $stats['progress'] }}%</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>No</th><th>Nama Siswa</th><th>NIS</th><th>Status</th>
                        <th>Rata-rata</th><th>Peringkat</th><th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $index => $student)
                        @php($card = $cards[$student->id] ?? null)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-semibold">{{ $student->name }}</td>
                            <td>{{ $student->nis }}</td>
                            <td>
                                @if ($card)
                                    <span class="badge-soft bg-soft-{{ $card->statusBadge() }}">{{ $card->statusLabel() }}</span>
                                @else
                                    <span class="badge-soft bg-soft-amber">Belum diisi</span>
                                @endif
                            </td>
                            <td>{{ $card?->average !== null ? number_format($card->average, 2, ',', '.') : '-' }}</td>
                            <td>{{ $card?->rank ?? '-' }}</td>
                            <td class="text-end text-nowrap">
                                @if ($card)
                                    @if ($user->isAdmin() || $user->isHomeroom())
                                        <a class="btn btn-sm btn-brand" href="{{ route('reports.edit', $card) }}" title="Isi rapor"><i class="bi bi-pencil-square"></i></a>
                                    @endif
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.preview', $card) }}" title="Preview"><i class="bi bi-eye"></i></a>
                                    <a class="btn btn-sm btn-outline-danger" href="{{ route('reports.pdf', $card) }}" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    @if ($user->isAdmin() || $user->isHomeroom())
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.word', $card) }}" title="Word"><i class="bi bi-file-earmark-word"></i></a>
                                    @endif
                                    @if ($user->isHeadmaster() || $user->isAdmin())
                                        @if ($card->status === 'disahkan')
                                            <form method="POST" action="{{ route('reports.unapprove', $card) }}" class="d-inline" data-confirm="Buka pengesahan rapor {{ $student->name }}?">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-warning" title="Buka pengesahan"><i class="bi bi-unlock"></i></button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('reports.approve', $card) }}" class="d-inline" data-confirm="Sahkan rapor {{ $student->name }}?">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-success" title="Sahkan" @disabled($card->status !== 'lengkap')><i class="bi bi-patch-check"></i></button>
                                            </form>
                                        @endif
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

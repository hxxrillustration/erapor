@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', $semester ? $semester->label.' · Tahun Pelajaran '.$year?->name : 'Belum ada semester aktif')

@section('content')
    @if ($user->isHomeroom())
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-indigo"><i class="bi bi-person-badge"></i></div>
                    <div class="value" style="font-size:18px">{{ $user->name }}</div>
                    <div class="label">Wali Kelas {{ $classes->pluck('name')->join(', ') }}</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-cyan"><i class="bi bi-people"></i></div>
                    <div class="value">{{ $stats['students'] }}</div>
                    <div class="label">Jumlah siswa</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-green"><i class="bi bi-check2-circle"></i></div>
                    <div class="value">{{ $stats['done'] }}</div>
                    <div class="label">Rapor lengkap</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-amber"><i class="bi bi-hourglass-split"></i></div>
                    <div class="value">{{ $stats['incomplete'] }}</div>
                    <div class="label">Belum lengkap</div>
                </div>
            </div>
        </div>

        <div class="panel mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <div class="panel-title">Daftar Siswa {{ $classes->pluck('name')->join(', ') }}</div>
                    <div class="panel-subtitle">Klik isi rapor untuk mulai mengisi nilai.</div>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('students.index') }}"><i class="bi bi-people me-1"></i> Daftar Siswa</a>
                    <a class="btn btn-brand btn-sm" href="{{ route('reports.index', ['class_id' => $classes->first()?->id]) }}"><i class="bi bi-pencil-square me-1"></i> Pengisian Rapor</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-modern align-middle">
                    <thead>
                        <tr><th>Nama Siswa</th><th>NIS</th><th>Status Rapor</th><th>Rata-rata</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            @php($card = $cards[$student->id] ?? null)
                            <tr>
                                <td class="fw-semibold">{{ $student->name }}</td>
                                <td>{{ $student->nis }}</td>
                                <td>
                                    @if ($card)
                                        <span class="badge-soft bg-soft-{{ $card->statusBadge() }}">{{ $card->statusLabel() }}</span>
                                    @else
                                        <span class="badge-soft bg-soft-amber">Belum diisi</span>
                                    @endif
                                </td>
                                <td>{{ $card?->average ?? '-' }}</td>
                                <td>
                                    @if ($card)
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.edit', $card) }}"><i class="bi bi-pencil"></i> Isi</a>
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.preview', $card) }}"><i class="bi bi-printer"></i></a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-indigo"><i class="bi bi-people-fill"></i></div>
                    <div class="value">{{ $stats['students'] }}</div>
                    <div class="label">Total siswa</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-cyan"><i class="bi bi-door-open-fill"></i></div>
                    <div class="value">{{ $stats['classes'] }}</div>
                    <div class="label">Total kelas</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-green"><i class="bi bi-check2-circle"></i></div>
                    <div class="value">{{ $stats['done'] }}</div>
                    <div class="label">Rapor selesai</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card-stat">
                    <div class="icon bg-soft-amber"><i class="bi bi-hourglass-split"></i></div>
                    <div class="value">{{ $stats['incomplete'] }}</div>
                    <div class="label">Rapor belum selesai</div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="panel-title">Progres Pengisian Rapor per Kelas</div>
                            <div class="panel-subtitle">Persentase siswa dengan rapor lengkap.</div>
                        </div>
                    </div>
                    <canvas id="progressChart" height="130"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="panel h-100">
                    <div class="panel-title mb-3">Ringkasan</div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Wali kelas</span><strong>{{ $stats['teachers'] }}</strong></div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Mata pelajaran</span><strong>{{ $stats['subjects'] }}</strong></div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Progres total</span><strong>{{ $stats['progress'] }}%</strong></div>
                    <div class="mt-3">
                        <div class="progress"><div class="progress-bar bg-success" style="width: {{ $stats['progress'] }}%"></div></div>
                    </div>
                    @if ($user->isHeadmaster())
                        <a class="btn btn-brand btn-sm w-100 mt-3" href="{{ route('reports.index') }}"><i class="bi bi-patch-check me-1"></i> Periksa &amp; Sahkan Rapor</a>
                    @else
                        <a class="btn btn-brand btn-sm w-100 mt-3" href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-text me-1"></i> Lihat Semua Rapor</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-title mb-3">Progres Setiap Kelas</div>
            <div class="table-responsive">
                <table class="table table-modern align-middle">
                    <thead>
                        <tr><th>Kelas</th><th>Wali Kelas</th><th>Siswa</th><th>Rapor Selesai</th><th style="width:28%">Progres</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($perClass as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['class']->name }}</td>
                                <td>{{ $row['class']->homeroomTeacher?->name ?? '-' }}</td>
                                <td>{{ $row['students'] }}</td>
                                <td>{{ $row['done'] }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1"><div class="progress-bar" style="width: {{ $row['progress'] }}%"></div></div>
                                        <span style="font-size:12px">{{ $row['progress'] }}%</span>
                                    </div>
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.index', ['class_id' => $row['class']->id]) }}">Lihat</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const ctx = document.getElementById('progressChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json($chartLabels),
                    datasets: [{
                        label: 'Progres (%)',
                        data: @json($chartValues),
                        backgroundColor: '#6366f1',
                        borderRadius: 7,
                        maxBarThickness: 34,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, max: 100, grid: { color: '#eef0f8' }, ticks: { callback: v => v + '%' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    </script>
@endpush

@extends('layouts.app')

@section('title', 'Isi Rapor')
@section('subtitle', $report->student->name.' · '.$report->schoolClass->name.' · '.$report->semester->name)

@section('content')
    <div class="panel mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="panel-title">{{ $report->student->name }}</div>
                <div class="panel-subtitle">
                    NIS {{ $report->student->nis }} · NISN {{ $report->student->nisn ?: '-' }} ·
                    {{ $report->schoolClass->name }} · {{ $report->semester->name }} {{ $report->semester->academicYear->name }}
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge-soft bg-soft-{{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.preview', $report) }}"><i class="bi bi-eye me-1"></i> Preview</a>
                <a class="btn btn-sm btn-outline-danger" href="{{ route('reports.pdf', $report) }}"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('reports.update', $report) }}" id="reportForm">
        @csrf @method('PUT')

        <div class="panel mb-3">
            <div class="panel-title mb-3">A. Sikap</div>
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="fw-semibold mb-2">1. Sikap Spiritual</div>
                    <label class="form-label">Predikat</label>
                    <select class="form-select mb-2" name="spiritual_predikat">
                        <option value="">- Pilih -</option>
                        @foreach (['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'] as $option)
                            <option value="{{ $option }}" @selected(($attitudes['spiritual']->predikat ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-control" name="spiritual_deskripsi" rows="3">{{ $attitudes['spiritual']->deskripsi ?? '' }}</textarea>
                </div>
                <div class="col-lg-6">
                    <div class="fw-semibold mb-2">2. Sikap Sosial</div>
                    <label class="form-label">Predikat</label>
                    <select class="form-select mb-2" name="sosial_predikat">
                        <option value="">- Pilih -</option>
                        @foreach (['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'] as $option)
                            <option value="{{ $option }}" @selected(($attitudes['sosial']->predikat ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-control" name="sosial_deskripsi" rows="3">{{ $attitudes['sosial']->deskripsi ?? '' }}</textarea>
                </div>
            </div>
        </div>

        <div class="panel mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="panel-title">B. Pengetahuan dan Keterampilan</div>
                    <div class="panel-subtitle">KKM sekolah {{ \App\Models\SchoolSetting::current()->kkm }}. Predikat terisi otomatis dari nilai.</div>
                </div>
                <span class="badge-soft bg-soft-indigo">{{ $subjects->flatten()->count() }} mata pelajaran</span>
            </div>

            @foreach (['Pengetahuan' => 'knowledge', 'Keterampilan' => 'skill'] as $label => $field)
                @php($scores = $field === 'knowledge' ? $knowledge : $skills)
                <div class="fw-semibold mt-3 mb-2">{{ $label }}</div>
                <div class="table-responsive">
                    <table class="table table-modern align-middle">
                        <thead>
                            <tr>
                                <th style="width:36px">No</th>
                                <th style="min-width:210px">Mata Pelajaran</th>
                                <th style="width:80px">Nilai</th>
                                <th style="width:80px">Predikat</th>
                                <th>Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($subjects as $group => $rows)
                                <tr><td colspan="5" class="fw-semibold" style="background:#f7f8fd">Kelompok {{ $group }}</td></tr>
                                @foreach ($rows as $index => $subject)
                                    @php($row = $scores[$subject->id] ?? null)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            {{ $subject->name }}
                                            <div class="text-muted" style="font-size:11.5px">KKM {{ $subject->effectiveKkm() }}</div>
                                        </td>
                                        <td>
                                            <input class="form-control form-control-sm score-input"
                                                   type="number" min="0" max="100" step="0.01"
                                                   name="{{ $field }}[{{ $subject->id }}][score]"
                                                   value="{{ $row?->score !== null ? (float) $row->score : '' }}"
                                                   data-predikat="predikat-{{ $field }}-{{ $subject->id }}">
                                        </td>
                                        <td>
                                            <span class="badge-soft bg-soft-indigo" id="predikat-{{ $field }}-{{ $subject->id }}">{{ $row?->predikat ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <textarea class="form-control form-control-sm" rows="2"
                                                          id="desc-{{ $field }}-{{ $subject->id }}"
                                                          name="{{ $field }}[{{ $subject->id }}][desc]">{{ $row?->deskripsi }}</textarea>
                                                <button class="btn btn-sm btn-outline-primary align-self-start auto-desc"
                                                        type="button"
                                                        data-url="{{ route('reports.auto-description', $report) }}"
                                                        data-subject="{{ $subject->id }}"
                                                        data-type="{{ $field === 'knowledge' ? 'pengetahuan' : 'keterampilan' }}"
                                                        data-score="score-{{ $field }}-{{ $subject->id }}"
                                                        data-desc="desc-{{ $field }}-{{ $subject->id }}"
                                                        data-predikat="predikat-{{ $field }}-{{ $subject->id }}"
                                                        title="Isi deskripsi otomatis">
                                                    <i class="bi bi-magic"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-7">
                <div class="panel h-100">
                    <div class="panel-title mb-3">C. Ekstrakurikuler</div>
                    @php($extras = $report->extracurriculars->values())
                    @for ($i = 0; $i < max(3, $extras->count()); $i++)
                        @php($row = $extras[$i] ?? null)
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-4">
                                @if ($i === 0)<label class="form-label">Kegiatan</label>@endif
                                <input class="form-control form-control-sm" name="extra[{{ $i }}][name]" value="{{ $row?->name }}" placeholder="Nama kegiatan">
                            </div>
                            <div class="col-3">
                                @if ($i === 0)<label class="form-label">Predikat</label>@endif
                                <input class="form-control form-control-sm" name="extra[{{ $i }}][predikat]" value="{{ $row?->predikat }}" placeholder="Baik">
                            </div>
                            <div class="col-5">
                                @if ($i === 0)<label class="form-label">Keterangan</label>@endif
                                <input class="form-control form-control-sm" name="extra[{{ $i }}][keterangan]" value="{{ $row?->keterangan }}" placeholder="Keterangan">
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            <div class="col-lg-5">
                <div class="panel h-100">
                    <div class="panel-title mb-3">D. Prestasi</div>
                    @php($achievements = $report->achievements->values())
                    @for ($i = 0; $i < max(2, $achievements->count()); $i++)
                        @php($row = $achievements[$i] ?? null)
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-6">
                                @if ($i === 0)<label class="form-label">Jenis prestasi</label>@endif
                                <input class="form-control form-control-sm" name="achievements[{{ $i }}][jenis]" value="{{ $row?->jenis }}">
                            </div>
                            <div class="col-6">
                                @if ($i === 0)<label class="form-label">Keterangan</label>@endif
                                <input class="form-control form-control-sm" name="achievements[{{ $i }}][keterangan]" value="{{ $row?->keterangan }}">
                            </div>
                        </div>
                    @endfor

                    <div class="panel-title mt-4 mb-3">E. Ketidakhadiran</div>
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="form-label">Sakit (hari)</label>
                            <input class="form-control form-control-sm" type="number" min="0" name="sakit" value="{{ $report->attendance->sakit ?? 0 }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Izin (hari)</label>
                            <input class="form-control form-control-sm" type="number" min="0" name="izin" value="{{ $report->attendance->izin ?? 0 }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Tanpa Keterangan</label>
                            <input class="form-control form-control-sm" type="number" min="0" name="alpha" value="{{ $report->attendance->alpha ?? 0 }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="panel-title mb-2">F. Catatan Wali Kelas</div>
                    <textarea class="form-control" name="note" rows="4" placeholder="Catatan perkembangan siswa">{{ $report->homeroomNote?->note }}</textarea>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="panel-title mb-2">G. Tanggapan Orang Tua/Wali</div>
                    <textarea class="form-control" name="parent_response" rows="4" placeholder="Tanggapan orang tua/wali">{{ $report->parentResponse?->response }}</textarea>
                </div>
            </div>
        </div>

        <div class="panel d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div class="text-muted" style="font-size:13px">
                Rata-rata saat ini: <strong>{{ $report->average !== null ? number_format($report->average, 2, ',', '.') : '-' }}</strong>
                @if ($report->rank)
                    · Peringkat <strong>{{ $report->rank }}</strong>
                @endif
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary" href="{{ route('reports.index', ['class_id' => $report->class_id]) }}">Kembali</a>
                <button class="btn btn-brand" type="submit"><i class="bi bi-save me-1"></i> Simpan Rapor</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        const rules = @json(\App\Models\SchoolSetting::current()->rules());
        const token = document.querySelector('meta[name="csrf-token"]').content;

        function predikatFor(score) {
            if (score === '' || score === null || isNaN(score)) return '-';
            const value = parseFloat(score);
            for (const rule of rules) {
                if (value >= rule.min) return rule.label;
            }
            return '-';
        }

        document.querySelectorAll('.score-input').forEach((input) => {
            input.addEventListener('input', () => {
                const badge = document.getElementById(input.dataset.predikat);
                if (badge) badge.textContent = predikatFor(input.value);
            });
        });

        document.querySelectorAll('.auto-desc').forEach((button) => {
            button.addEventListener('click', async () => {
                const input = button.closest('tr').querySelector('.score-input');
                const description = document.getElementById(button.dataset.desc);
                const badge = document.getElementById(button.dataset.predikat);

                const params = new URLSearchParams({
                    subject_id: button.dataset.subject,
                    type: button.dataset.type,
                    score: input.value ?? '',
                });

                button.disabled = true;
                try {
                    const response = await fetch(`${button.dataset.url}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) throw new Error('Gagal mengambil deskripsi');
                    const data = await response.json();
                    description.value = data.description;
                    if (badge) badge.textContent = data.predikat ?? '-';
                } catch (error) {
                    alert('Deskripsi otomatis gagal dimuat. Isi deskripsi secara manual.');
                } finally {
                    button.disabled = false;
                }
            });
        });
    </script>
@endpush

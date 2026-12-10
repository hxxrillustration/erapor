@php
    $student = $card->student;
    $class = $card->schoolClass;
    $semester = $card->semester;
    $year = $semester->academicYear;
    $semesterShort = $semester->term === 'ganjil' ? '1 (Ganjil)' : '2 (Genap)';
    $wali = $card->homeroomTeacher?->name ?? $settings->headmaster_name;
    $kepsek = $settings->headmasterFor($class->jenjang);
    $extras = array_slice($extras, 0, max(2, count($extras)));
    $achievements = array_slice($achievements, 0, max(2, count($achievements)));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor {{ $student->name }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e9ecf3;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #000;
        }
        body.pdf { background: #fff; }
        body.pdf .page { width: 183.9mm; height: 263.5mm; }

        .page {
            position: relative;
            width: 210mm;
            height: 297mm;
            padding: 18.7mm 13.1mm 14.8mm;
            background: #fff;
            margin: 0 auto 8mm;
            overflow: hidden;
            page-break-after: always;
        }
        .page:last-child { page-break-after: auto; }
        body:not(.pdf) .page { box-shadow: 0 6px 24px rgba(15, 23, 42, .16); }
        body.pdf .page { margin: 0; box-shadow: none; }

        /* ---------- Kop identitas: 3 kolom seperti dokumen asli ---------- */
        .hdr { position: absolute; left: 13.1mm; top: 18.7mm; width: 183.9mm; height: 30mm; }
        .hdr div { position: absolute; font-size: 10pt; line-height: 14.2pt; white-space: nowrap; }
        .hdr .c1 { left: 2.9mm; }
        .hdr .c2 { left: 62.8mm; }
        .hdr .c3 { left: 125.9mm; }
        .hdr .lbl { position: absolute; left: 0; }
        .hdr .cln { position: absolute; left: 35.9mm; }
        .hdr .val { position: absolute; left: 29.9mm; }
        .hdr .r1 { top: 1.1mm; }
        .hdr .r2 { top: 6.05mm; }
        .hdr .r3 { top: 11.05mm; }
        .hdr .r3b { top: 11.85mm; }
        .hdr .school { left: 64.1mm; }
        .hdr .nisn { position: absolute; left: 2.9mm; top: 17.5mm; font-size: 11pt; line-height: 13pt; white-space: nowrap; }
        .hdr .nisn .val { left: 60.6mm; }
        .hdr .rule { position: absolute; left: 1.9mm; top: 23.9mm; width: 180mm; height: 0; border-top: 1.1pt solid #000; }

        /* ---------- Isi ---------- */
        .body { position: absolute; left: 15.3mm; top: 45.6mm; width: 180mm; }
        .title { font-size: 14pt; font-weight: bold; text-align: center; margin: 0 0 0 0; line-height: 16pt; }
        .section { font-size: 10pt; font-weight: bold; margin: 0 0 0 0.75mm; line-height: 11.5pt; }
        .sub { font-size: 10pt; font-weight: bold; margin: 0 0 0 0.75mm; line-height: 11.5pt; }
        .kkm { font-size: 10pt; font-weight: bold; margin: 0 0 0 0.75mm; line-height: 11.5pt; }

        table.t { width: 180mm; border-collapse: collapse; table-layout: fixed; margin: 0; }
        table.t th, table.t td { border: 0.75pt solid #000; padding: 0.6mm 2.9mm 0 2.9mm; vertical-align: top; text-align: left; font-weight: normal; }
        table.t th { background: #F8F8FF; font-weight: bold; }

        /* sikap */
        table.sikap th { text-align: center; font-size: 11pt; height: 7.3mm; vertical-align: middle; }
        table.sikap td { font-size: 10pt; }
        table.sikap tr.data td { height: 47.7mm; }
        table.sikap td.pred { text-align: center; font-size: 11pt; font-weight: bold; padding-top: 2.2mm; }
        table.sikap td.desc { padding-top: 2.2mm; }

        /* nilai */
        table.t tr.wrow td { border: none; height: 0; padding: 0; font-size: 0; line-height: 0; }
        table.nilai th.h { font-size: 10pt; text-align: center; vertical-align: middle; height: 6mm; }
        table.nilai th.s { font-size: 9pt; text-align: center; vertical-align: middle; height: 8.4mm; }
        table.nilai td { font-size: 9pt; line-height: 10.5pt; }
        table.nilai td.c { text-align: center; }
        table.nilai td.kelompok { font-size: 10pt; font-weight: bold; height: 7.2mm; padding-top: 1.1mm; }
        table.nilai td.desc { font-size: 8pt; line-height: 9.9pt; }

        /* halaman kegiatan */
        table.ekstra th, table.prestasi th { font-size: 10pt; text-align: center; vertical-align: middle; height: 10mm; }
        table.ekstra td, table.prestasi td { font-size: 10pt; height: 6mm; padding-top: 0.85mm; }
        table.hadir td { font-size: 10pt; padding-top: 0; height: 6mm; }
        table.hadir td.c { text-align: center; }

        .note { font-size: 10pt; font-weight: bold; font-style: italic; margin: 0; line-height: 12pt; }

        /* ---------- Tanda tangan ---------- */
        .sig { position: absolute; left: 13.1mm; width: 183.9mm; }
        .sig .row { position: absolute; font-size: 10pt; line-height: 12pt; white-space: nowrap; }
        .sig .left { left: 2.9mm; }
        .sig .right { left: 117.9mm; }
        .sig .kepala { left: 62.9mm; }
        .sig .name { font-weight: bold; }
        

        .toolbar {
            position: sticky; top: 0; z-index: 10;
            background: #1e1b4b; color: #fff;
            padding: 9px 18px;
            display: flex; gap: 8px; align-items: center; justify-content: space-between;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .toolbar .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .toolbar a, .toolbar button {
            font: inherit; font-size: 13px; text-decoration: none;
            background: rgba(255,255,255,.12); color: #fff;
            border: 1px solid rgba(255,255,255,.25); border-radius: 8px;
            padding: 6px 12px; cursor: pointer;
        }
        .toolbar a:hover, .toolbar button:hover { background: rgba(255,255,255,.22); }
        .toolbar .title { font-weight: 600; font-size: 14px; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .page { box-shadow: none; margin: 0; }
        }
    </style>
</head>
<body class="{{ $pdf ? 'pdf' : '' }}">
@unless ($pdf)
    <div class="toolbar">
        <div class="title"><i>Rapor</i> {{ $student->name }} — {{ $class->name }}</div>
        <div class="actions">
            <a href="{{ route('reports.index', ['class_id' => $card->class_id]) }}">Kembali</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isHomeroom())
                <a href="{{ route('reports.edit', $card) }}">Isi Rapor</a>
            @endif
            <a href="{{ route('reports.pdf', $card) }}">Unduh PDF</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isHomeroom())
                <a href="{{ route('reports.word', $card) }}">Unduh Word</a>
            @endif
            <button type="button" onclick="window.print()">Cetak</button>
        </div>
    </div>
@endunless

@php
    $kop = function () use ($settings, $student, $class, $semesterShort, $semester, $year) {
        echo '<div class="hdr">';
        echo '<div class="c1 r1"><span class="lbl">Nama Sekolah</span><span class="cln">:</span></div>';
        echo '<div class="c1 r2"><span class="lbl">Alamat</span><span class="cln">:</span></div>';
        echo '<div class="c1 r3"><span class="lbl">Nama Peserta Didik</span><span class="cln">:</span></div>';
        echo '<div class="school r1">'.e($settings->name).'</div>';
        echo '<div class="c2 r2">'.e($settings->address).'</div>';
        echo '<div class="c2 r3b">'.e($student->name).'</div>';
        echo '<div class="c3 r1"><span class="lbl">Kelas</span><span class="val">: '.e($class->name).'</span></div>';
        echo '<div class="c3 r2"><span class="lbl">Semester</span><span class="val">: '.e($semesterShort).'</span></div>';
        echo '<div class="c3 r3b"><span class="lbl">Pelajaran</span><span class="val">: '.e($year->name).'</span></div>';
        echo '<div class="nisn"><span class="lbl">Nomor Induk/NISN  :</span><span class="val">'.e($student->nis.' / '.($student->nisn ?: '-')).'</span></div>';
        echo '<div class="rule"></div>';
        echo '</div>';
    };
@endphp

{{-- ============ Halaman 1: Sikap ============ --}}
<div class="page">
    @php($kop())
    <div class="body" style="top: 47.93mm;">
        <div class="title">PENCAPAIAN KOMPETENSI PESERTA DIDIK</div>

        @if ($sections['sikap'] ?? true)
            <div class="section" style="margin-top: 8.9mm;">A. SIKAP</div>

            <div class="sub" style="margin-top: 3.85mm;">1. Sikap Spiritual</div>
            <table class="t sikap" style="margin-top: 1.44mm;">
                <tr><th style="width:19.44%">Predikat</th><th style="width:80.56%">Deskripsi</th></tr>
                <tr class="data">
                    <td class="pred" style="width:19.44%">{{ $card->spiritual?->predikat ?: '-' }}</td>
                    <td class="desc" style="width:80.56%">{{ $card->spiritual?->deskripsi ?: '' }}</td>
                </tr>
            </table>

            <div class="sub" style="margin-top: 5.6mm;">2. Sikap Sosial</div>
            <table class="t sikap" style="margin-top: 1.44mm;">
                <tr><th style="width:19.44%">Predikat</th><th style="width:80.56%">Deskripsi</th></tr>
                <tr class="data">
                    <td class="pred" style="width:19.44%">{{ $card->sosial?->predikat ?: '-' }}</td>
                    <td class="desc" style="width:80.56%">{{ $card->sosial?->deskripsi ?: '' }}</td>
                </tr>
            </table>
        @endif
    </div>

    @if ($sections['pengesahan'] ?? true)
        <div class="sig" style="top: 212.4mm;">
            <div class="row right">{{ $settings->city }}, {{ $tanggal }}</div>
            <div class="row right" style="top: 4mm;">Wali Kelas,</div>
            <div class="row right name" style="top: 26.7mm;">{{ $wali }}</div>
        </div>
    @endif
</div>

{{-- ============ Halaman 2: Pengetahuan ============ --}}
<div class="page">
    @php($kop())
    <div class="body" style="top: 47.72mm;">
        @if ($sections['pengetahuan'] ?? true)
            <div class="section" style="margin-top: 0.5mm;">B. PENGETAHUAN DAN KETERAMPILAN</div>
            <div class="kkm" style="margin-top: 1.85mm;">Kriteria Ketuntasan Minimal = {{ $settings->kkm }}</div>

            <table class="t nilai" style="margin-top: 1.2mm;">
                <tr class="wrow"><td style="width:4.44%"></td><td style="width:22.22%"></td><td style="width:6.67%"></td><td style="width:7.78%"></td><td style="width:58.89%"></td></tr>
                <tr>
                    <th class="h" rowspan="2" style="width:4.44%">No</th>
                    <th class="h" rowspan="2" style="width:22.22%">Mata Pelajaran</th>
                    <th class="h" colspan="3" style="width:73.34%">Pengetahuan</th>
                </tr>
                <tr>
                    <th class="s" style="width:6.67%">Nilai</th>
                    <th class="s" style="width:7.78%">Predikat</th>
                    <th class="s" style="width:58.89%">Deskripsi</th>
                </tr>
                @foreach ($groups as $group => $subjects)
                    <tr><td class="kelompok" colspan="5">Kelompok {{ $group }}</td></tr>
                    @foreach ($subjects as $index => $subject)
                        @php($score = $knowledge[$subject->id] ?? null)
                        <tr>
                            <td class="c">{{ $index + 1 }}</td>
                            <td>{{ $subject->name }}</td>
                            <td class="c">{{ $score?->score !== null ? (int) $score->score : '' }}</td>
                            <td class="c">{{ $score?->predikat ?? '' }}</td>
                            <td class="desc">{{ $score?->deskripsi ?? '' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </table>
        @endif
    </div>

    @if ($sections['pengesahan'] ?? true)
        <div class="sig" style="top: 198.6mm;">
            <div class="row right">{{ $settings->city }}, {{ $tanggal }}</div>
            <div class="row right" style="top: 4mm;">Wali Kelas,</div>
            <div class="row right name" style="top: 26.7mm;">{{ $wali }}</div>
        </div>
    @endif
</div>

{{-- ============ Halaman 3: Keterampilan ============ --}}
<div class="page">
    @php($kop())
    <div class="body" style="top: 47.72mm;">
        @if ($sections['keterampilan'] ?? true)
            <div class="kkm" style="margin-top: 0.5mm;">Kriteria Ketuntasan Minimal = {{ $settings->kkm }}</div>

            <table class="t nilai" style="margin-top: 1.2mm;">
                <tr class="wrow"><td style="width:4.44%"></td><td style="width:22.22%"></td><td style="width:6.67%"></td><td style="width:7.78%"></td><td style="width:58.89%"></td></tr>
                <tr>
                    <th class="h" rowspan="2" style="width:4.44%">No</th>
                    <th class="h" rowspan="2" style="width:22.22%">Mata Pelajaran</th>
                    <th class="h" colspan="3" style="width:73.34%">Keterampilan</th>
                </tr>
                <tr>
                    <th class="s" style="width:6.67%">Nilai</th>
                    <th class="s" style="width:7.78%">Predikat</th>
                    <th class="s" style="width:58.89%">Deskripsi</th>
                </tr>
                @foreach ($groups as $group => $subjects)
                    <tr><td class="kelompok" colspan="5">Kelompok {{ $group }}</td></tr>
                    @foreach ($subjects as $index => $subject)
                        @php($score = $skills[$subject->id] ?? null)
                        <tr>
                            <td class="c">{{ $index + 1 }}</td>
                            <td>{{ $subject->name }}</td>
                            <td class="c">{{ $score?->score !== null ? (int) $score->score : '' }}</td>
                            <td class="c">{{ $score?->predikat ?? '' }}</td>
                            <td class="desc">{{ $score?->deskripsi ?? '' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </table>
        @endif
    </div>

    @if ($sections['pengesahan'] ?? true)
        <div class="sig" style="top: 191.6mm;">
            <div class="row right">{{ $settings->city }}, {{ $tanggal }}</div>
            <div class="row right" style="top: 4mm;">Wali Kelas,</div>
            <div class="row right name" style="top: 26.7mm;">{{ $wali }}</div>
        </div>
    @endif
</div>

{{-- ============ Halaman 4: Kegiatan, kehadiran, catatan, tanda tangan ============ --}}
<div class="page">
    @php($kop())
    <div class="body" style="top: 47.7mm;">
        @if ($sections['ekstrakurikuler'] ?? true)
            <div class="section" style="margin-top: 2.9mm;">C. EKSTRAKURIKULER</div>
            <table class="t ekstra" style="margin-top: 0mm;">
                <tr><th style="width:4.44%">No</th><th style="width:27.78%">Kegiatan Ekstrakurikuler</th><th style="width:16.67%">Predikat</th><th style="width:51.11%">Keterangan</th></tr>
                @foreach ($extras as $index => $row)
                    <tr>
                        <td style="text-align:center">{{ $index + 1 }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td style="text-align:center">{{ $row['predikat'] }}</td>
                        <td>{{ $row['keterangan'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($sections['prestasi'] ?? true)
            <div class="section" style="margin-top: 5.0mm;">D. PRESTASI</div>
            <table class="t prestasi" style="margin-top: 0mm;">
                <tr><th style="width:4.44%">No</th><th style="width:27.78%">Jenis Prestasi</th><th style="width:67.78%">Keterangan</th></tr>
                @foreach ($achievements as $index => $row)
                    <tr>
                        <td style="text-align:center">{{ $index + 1 }}</td>
                        <td>{{ $row['jenis'] }}</td>
                        <td>{{ $row['keterangan'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($sections['ketidakhadiran'] ?? true)
            <div class="section" style="margin-top: 5.0mm;">E. KETIDAKHADIRAN</div>
            <table class="t hadir" style="margin-top: 2.5mm; width: 86mm;">
                <tr><td style="width:51.86%">Sakit</td><td class="c" style="width:15.58%">:</td><td class="c" style="width:8.72%">{{ $attendance['sakit'] }}</td><td style="width:23.84%">hari</td></tr>
                <tr><td>Izin</td><td class="c">:</td><td class="c">{{ $attendance['izin'] }}</td><td>hari</td></tr>
                <tr><td>Tanpa Keterangan</td><td class="c">:</td><td class="c">{{ $attendance['alpha'] }}</td><td>hari</td></tr>
            </table>
        @endif

        @if ($sections['catatan'] ?? true)
            <div class="section" style="margin-top: 4.3mm;">F. CATATAN WALI KELAS</div>
            <div style="height: 20.6mm; padding-top: 3.5mm;">
                <div class="note" style="margin-left: 9.4mm;">{{ $note }}</div>
            </div>
        @endif

        @if ($sections['tanggapan'] ?? true)
            <div class="section" style="margin-top: 4.1mm;">G. TANGGAPAN ORANG TUA/WALI</div>
            <div style="height: 26.5mm; padding-top: 6.1mm;">
                <div class="note" style="margin-left: 9.4mm;">{{ $parent_response }}</div>
            </div>
        @endif
    </div>

    @if ($sections['pengesahan'] ?? true)
        <div class="sig" style="top: 214.6mm;">
            <div class="row left">Mengetahui</div>
            <div class="row right">Medan, {{ $tanggal }}</div>
            <div class="row left" style="top: 3.85mm;">Orang Tua/Wali,</div>
            <div class="row right" style="top: 3.85mm;">Wali Kelas,</div>
            <div class="row left" style="top: 18.45mm;">............................</div>
            <div class="row right name" style="top: 18.45mm;">{{ $wali }}</div>
            <div class="row kepala" style="top: 25.0mm;">Mengetahui</div>
            <div class="row kepala" style="top: 28.5mm;">Kepala Sekolah</div>
            <div class="row kepala name" style="top: 43.4mm;">{{ $kepsek }}</div>
        </div>
    @endif
</div>
</body>
</html>

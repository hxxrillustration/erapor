@extends('layouts.app')

@section('title', 'Import Siswa')
@section('subtitle', 'Unggah data siswa dari file Excel atau CSV')

@section('content')
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="panel">
                <div class="panel-title mb-3">Unggah File</div>
                <form method="POST" action="{{ route('students.import.process') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">File Excel/CSV</label>
                        <input class="form-control" type="file" name="file" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kelas tujuan (opsional)</label>
                        <select class="form-select" name="class_id">
                            <option value="">Gunakan kolom "Kelas" dari file</option>
                            @foreach (\App\Models\SchoolClass::orderBy('level')->get() as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-brand" type="submit"><i class="bi bi-upload me-1"></i> Import</button>
                    <a class="btn btn-outline-secondary" href="{{ route('students.index') }}">Kembali</a>
                </form>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel">
                <div class="panel-title mb-3">Format Kolom</div>
                <ol class="text-muted" style="font-size:13.5px;line-height:2">
                    <li>Nama</li>
                    <li>NIS (wajib, harus unik)</li>
                    <li>NISN</li>
                    <li>JK (L/P)</li>
                    <li>Tempat Lahir</li>
                    <li>Tanggal Lahir (YYYY-MM-DD)</li>
                    <li>Orang Tua</li>
                    <li>Alamat</li>
                    <li>Kelas (mis. "Kelas 1")</li>
                </ol>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('students.template') }}"><i class="bi bi-download me-1"></i> Unduh template Excel</a>
            </div>
        </div>
    </div>
@endsection

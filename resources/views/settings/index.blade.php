@extends('layouts.app')

@section('title', 'Pengaturan')
@section('subtitle', 'Identitas sekolah, KKM, predikat, template rapor, dan backup')

@section('content')
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="panel mb-3">
                    <div class="panel-title mb-3">Identitas Sekolah</div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama sekolah</label>
                            <input class="form-control" name="name" value="{{ old('name', $settings->name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kota</label>
                            <input class="form-control" name="city" value="{{ old('city', $settings->city) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <input class="form-control" name="address" value="{{ old('address', $settings->address) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telepon</label>
                            <input class="form-control" name="phone" value="{{ old('phone', $settings->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input class="form-control" type="email" name="email" value="{{ old('email', $settings->email) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kepala Sekolah SD</label>
                            <input class="form-control" name="headmaster_name_sd" value="{{ old('headmaster_name_sd', $settings->headmaster_name_sd) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">NIP kepala sekolah SD</label>
                            <input class="form-control" name="headmaster_nip_sd" value="{{ old('headmaster_nip_sd', $settings->headmaster_nip_sd) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kepala Sekolah SMP</label>
                            <input class="form-control" name="headmaster_name_smp" value="{{ old('headmaster_name_smp', $settings->headmaster_name_smp) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">NIP kepala sekolah SMP</label>
                            <input class="form-control" name="headmaster_nip_smp" value="{{ old('headmaster_nip_smp', $settings->headmaster_nip_smp) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Logo sekolah</label>
                            <input class="form-control" type="file" name="logo" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Logo saat ini</label>
                            <div>
                                @if ($settings->logo_path && file_exists(public_path($settings->logo_path)))
                                    <img src="{{ asset($settings->logo_path) }}" alt="Logo" style="height:56px">
                                @else
                                    <span class="text-muted">Belum ada logo</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel mb-3">
                    <div class="panel-title mb-3">KKM &amp; Predikat</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">KKM sekolah</label>
                            <input class="form-control" type="number" name="kkm" value="{{ old('kkm', $settings->kkm) }}" min="0" max="100" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label d-block">Peringkat otomatis</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="ranking" name="ranking_enabled" value="1" @checked(old('ranking_enabled', $settings->ranking_enabled))>
                                <label class="form-check-label" for="ranking">Aktifkan fitur peringkat</label>
                            </div>
                        </div>
                    </div>

                    <label class="form-label mt-3 d-block">Rentang predikat (batas minimal)</label>
                    @foreach ($settings->rules() as $index => $rule)
                        <div class="row g-2 align-items-center mb-2">
                            <div class="col-6">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Nilai ≥</span>
                                    <input class="form-control" type="number" name="rules[{{ $index }}][min]" value="{{ $rule['min'] }}" min="0" max="100">
                                </div>
                            </div>
                            <div class="col-4">
                                <input class="form-control form-control-sm" name="rules[{{ $index }}][label]" value="{{ $rule['label'] }}" maxlength="5">
                            </div>
                        </div>
                    @endforeach
                    <div class="text-muted" style="font-size:12px">Predikat A, B, C, D dapat diubah sesuai kebijakan sekolah.</div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="panel mb-3">
                    <div class="panel-title">Template Rapor</div>
                    <div class="panel-subtitle mb-3">Pilih bagian yang tampil di rapor.</div>

                    @foreach ($templates as $template)
                        @php($sections = $template->sectionsOr())
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex gap-2 mb-2">
                                <input class="form-control form-control-sm" name="templates[{{ $template->id }}][name]" value="{{ $template->name }}">
                                @if ($templates->count() > 1)
                                    <span class="badge-soft bg-soft-indigo align-self-center">{{ $template->jenjang }}{{ $template->level ? ' '.$template->level : '' }}</span>
                                @endif
                            </div>
                            <div class="row g-1">
                                @foreach (['sikap' => 'Sikap', 'pengetahuan' => 'Pengetahuan', 'keterampilan' => 'Keterampilan', 'ekstrakurikuler' => 'Ekstrakurikuler', 'prestasi' => 'Prestasi', 'ketidakhadiran' => 'Ketidakhadiran', 'catatan' => 'Catatan Wali Kelas', 'tanggapan' => 'Tanggapan Orang Tua', 'pengesahan' => 'Pengesahan'] as $key => $label)
                                    <div class="col-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="sec-{{ $template->id }}-{{ $key }}" name="templates[{{ $template->id }}][sections][{{ $key }}]" value="1" @checked($sections[$key] ?? true)>
                                            <label class="form-check-label" for="sec-{{ $template->id }}-{{ $key }}" style="font-size:12.5px">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="panel mb-3">
                    <div class="panel-title mb-2">Tambah Template</div>
                    <div class="panel-subtitle mb-3">Buat template khusus untuk satu tingkat kelas.</div>
                    <form method="POST" action="{{ route('settings.templates.store') }}">
                        @csrf
                        <input class="form-control form-control-sm mb-2" name="name" placeholder="Nama template" required>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <select class="form-select form-select-sm" name="jenjang">
                                    <option value="ALL">SD &amp; SMP</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <select class="form-select form-select-sm" name="level">
                                    <option value="">Semua tingkat</option>
                                    @for ($i = 1; $i <= 9; $i++)
                                        <option value="{{ $i }}">Kelas {{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <button class="btn btn-outline-primary btn-sm w-100" type="submit"><i class="bi bi-plus-lg me-1"></i> Tambah Template</button>
                    </form>
                </div>

                <div class="panel mb-3">
                    <div class="panel-title mb-2">Backup Database</div>
                    <div class="panel-subtitle mb-3">Unduh salinan seluruh data dalam file .sql.</div>
                    <a class="btn btn-outline-primary w-100" href="{{ route('settings.backup') }}"><i class="bi bi-database-down me-1"></i> Unduh Backup</a>
                </div>

                <button class="btn btn-brand w-100" type="submit"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
            </div>
        </div>
    </form>
@endsection

@extends('layouts.app')

@section('title', 'Ganti Password')
@section('subtitle', 'Keamanan akun')

@section('content')
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="panel">
                <div class="panel-title">Ganti Password</div>
                <div class="panel-subtitle mb-4">Gunakan minimal 6 karakter.</div>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Password saat ini</label>
                        <input class="form-control" id="current_password" type="password" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password baru</label>
                        <input class="form-control" id="password" type="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Ulangi password baru</label>
                        <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required>
                    </div>
                    <button class="btn btn-brand" type="submit"><i class="bi bi-shield-check me-1"></i> Simpan Password</button>
                </form>
            </div>
        </div>
    </div>
@endsection

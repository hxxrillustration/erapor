<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · E-Rapor Sekolah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="app-body">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <span>E-Rapor<br><small style="font-weight:400;font-size:11px;color:#a5b4fc">SD &amp; SMP</small></span>
        </div>

        @php($user = auth()->user())
        <div class="nav-label">Menu Utama</div>
        <a class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        @if ($user->isAdmin())
            <a class="nav-item {{ request()->routeIs('students.*') ? 'active' : '' }}" href="{{ route('students.index') }}">
                <i class="bi bi-people-fill"></i> Data Siswa
            </a>
            <a class="nav-item {{ request()->routeIs('classes.*') ? 'active' : '' }}" href="{{ route('classes.index') }}">
                <i class="bi bi-door-open-fill"></i> Kelas
            </a>
            <a class="nav-item {{ request()->routeIs('subjects.*') ? 'active' : '' }}" href="{{ route('subjects.index') }}">
                <i class="bi bi-journal-bookmark-fill"></i> Mata Pelajaran
            </a>
            <a class="nav-item {{ request()->routeIs('teachers.*') ? 'active' : '' }}" href="{{ route('teachers.index') }}">
                <i class="bi bi-person-badge-fill"></i> Wali Kelas
            </a>
            <a class="nav-item {{ request()->routeIs('academic.*') ? 'active' : '' }}" href="{{ route('academic.index') }}">
                <i class="bi bi-calendar3"></i> Tahun Ajaran
            </a>
        @endif

        @if ($user->isHomeroom())
            <a class="nav-item {{ request()->routeIs('students.*') ? 'active' : '' }}" href="{{ route('students.index') }}">
                <i class="bi bi-people-fill"></i> Siswa Kelas Saya
            </a>
        @endif

        @if ($user->isHeadmaster())
            <a class="nav-item {{ request()->routeIs('students.*') ? 'active' : '' }}" href="{{ route('students.index') }}">
                <i class="bi bi-people-fill"></i> Data Siswa
            </a>
        @endif

        <div class="nav-label">Rapor</div>
        <a class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
            <i class="bi bi-file-earmark-text-fill"></i>
            {{ $user->isHeadmaster() ? 'Progres & Pengesahan' : 'Pengisian Rapor' }}
        </a>

        @if ($user->isAdmin())
            <div class="nav-label">Sistem</div>
            <a class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                <i class="bi bi-gear-fill"></i> Pengaturan
            </a>
        @endif

        <div class="sidebar-user">
            <div class="fw-semibold text-white">{{ $user->name }}</div>
            <div>{{ $user->role_name }}</div>
            <div class="mt-2 d-grid gap-1">
                <a class="nav-item m-0 {{ request()->routeIs('password.*') ? 'active' : '' }}" href="{{ route('password.edit') }}">
                    <i class="bi bi-key-fill"></i> Ganti Password
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-item m-0 border-0 bg-transparent w-100 text-start">
                        <i class="bi bi-box-arrow-right"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="sidebar-backdrop d-none" id="sidebarBackdrop"></div>

    <main class="main-content">
        <div class="topbar">
            <div class="d-flex align-items-start gap-2">
                <button class="menu-toggle" id="menuToggle" type="button"><i class="bi bi-list"></i></button>
                <div>
                    <h1>@yield('title', 'Dashboard')</h1>
                    <div class="subtitle">@yield('subtitle', 'Tahun Ajaran '.(\App\Models\Semester::active()?->academicYear?->name ?? '-'))</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge-soft bg-soft-indigo d-none d-sm-inline">{{ $user->role_name }}</span>
                <span class="badge-soft bg-soft-cyan d-none d-md-inline">
                    {{ \App\Models\Semester::active()?->name ?? 'Belum ada semester' }}
                </span>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-info-circle-fill me-1"></i> {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Periksa kembali data Anda.</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    document.getElementById('menuToggle')?.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        backdrop.classList.toggle('d-none');
    });
    backdrop?.addEventListener('click', () => {
        sidebar.classList.remove('open');
        backdrop.classList.add('d-none');
    });

    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
</script>
@stack('scripts')
</body>
</html>

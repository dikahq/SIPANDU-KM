<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIPANDU-KM') - Kota Nusantara Jaya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        main {
            flex: 1;
        }
        .navbar-brand {
            letter-spacing: 0.3px;
        }
        .card {
            border-radius: 0.75rem;
        }
        @media (min-width: 992px) {
            .nav-item.dropdown-hover:hover > .dropdown-menu,
            .nav-item.dropdown-hover:focus-within > .dropdown-menu {
                display: block;
                margin-top: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $authUser = auth()->user();
        $brandRoute = $authUser ? route($authUser->dashboardRouteName()) : route('login');
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ $brandRoute }}">
                <i class="bi bi-building-check"></i>
                <span>SIPANDU-KM</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSipandu" aria-controls="navbarSipandu" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSipandu">
                @auth
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        @if ($authUser->isWarga())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('warga.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('warga.dashboard') }}">
                                    <i class="bi bi-house-door me-1"></i>Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('warga.pengaduan.create') ? 'active fw-semibold' : '' }}" href="{{ route('warga.pengaduan.create') }}">
                                    <i class="bi bi-plus-circle me-1"></i>Buat Pengaduan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('warga.pengaduan.index', 'warga.pengaduan.show') ? 'active fw-semibold' : '' }}" href="{{ route('warga.pengaduan.index') }}">
                                    <i class="bi bi-ticket-detailed me-1"></i>Tiket Saya
                                </a>
                            </li>
                        @elseif ($authUser->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('admin.dashboard') }}">
                                    <i class="bi bi-speedometer2 me-1"></i>Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.pengaduan.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.pengaduan.index') }}">
                                    <i class="bi bi-inbox me-1"></i>Verifikasi Tiket
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.kecamatan.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.kecamatan.index') }}">
                                    Kecamatan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.kelurahan.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.kelurahan.index') }}">
                                    Kelurahan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.kategori.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.kategori.index') }}">
                                    Kategori
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.tag.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.tag.index') }}">
                                    Tag Masalah
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.pekerja.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.pekerja.index') }}">
                                    Pekerja Wilayah
                                </a>
                            </li>
                        @elseif ($authUser->isPekerja())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('pekerja.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('pekerja.dashboard') }}">
                                    <i class="bi bi-tools me-1"></i>Dashboard Wilayah
                                </a>
                            </li>
                        @endif
                    </ul>

                    <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 text-white">
                        @if ($authUser->isPekerja() && $authUser->kelurahan)
                            <span class="badge text-bg-info">
                                <i class="bi bi-geo-alt me-1"></i>Kel. {{ $authUser->kelurahan->nama_kelurahan }}
                            </span>
                        @endif

                        <div class="small">
                            <span class="badge text-bg-light text-primary me-1">{{ $authUser->roleLabel() }}</span>
                            <span class="fw-medium">{{ $authUser->nama_lengkap }}</span>
                        </div>

                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm">
                                <i class="bi bi-box-arrow-right me-1"></i>Keluar
                            </button>
                        </form>
                    </div>
                @else
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item dropdown dropdown-hover">
                            <a
                                class="nav-link dropdown-toggle {{ request()->routeIs('login', 'login.*') ? 'active fw-semibold' : '' }}"
                                href="#"
                                id="navbarMasukDropdown"
                                role="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navbarMasukDropdown">
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('login', 'login.warga') ? 'active' : '' }}" href="{{ route('login.warga') }}">
                                        <i class="bi bi-person me-2"></i>Masuk sebagai Warga
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('login.admin') ? 'active' : '' }}" href="{{ route('login.admin') }}">
                                        <i class="bi bi-shield-check me-2"></i>Masuk sebagai Admin Kota
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('login.pekerja') ? 'active' : '' }}" href="{{ route('login.pekerja') }}">
                                        <i class="bi bi-tools me-2"></i>Masuk sebagai Pekerja Wilayah
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('register') ? 'active fw-semibold' : '' }}" href="{{ route('register') }}">
                                <i class="bi bi-person-plus me-1"></i>Daftar Warga
                            </a>
                        </li>
                    </ul>
                @endauth
            </div>
        </div>
    </nav>

    <main class="py-4">
        <div class="container">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            &copy; {{ date('Y') }} SIPANDU-KM &mdash; Sistem Informasi Layanan Pengaduan Masyarakat Kota Nusantara Jaya
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>

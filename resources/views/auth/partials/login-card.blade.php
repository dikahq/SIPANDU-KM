<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="{{ $iconClass }} fs-1 mb-2">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <span class="badge {{ $badgeClass }} mb-2">{{ $roleBadge }}</span>
                    <h1 class="h4 fw-bold mb-1">{{ $heading }}</h1>
                    <p class="text-muted small mb-0">{{ $subtitle }}</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ $action }}" method="POST" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input
                            type="email"
                            class="form-control @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="{{ $emailPlaceholder }}"
                            required
                            autofocus
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                        <input
                            type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            id="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn {{ $buttonClass }} fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>{{ $buttonLabel }}
                        </button>
                    </div>
                </form>

                @if (! empty($showRegisterLink))
                    <div class="text-center small text-muted mb-3">
                        Belum punya akun warga?
                        <a href="{{ route('register') }}" class="text-decoration-none fw-semibold">Daftar sekarang</a>
                    </div>
                @endif

                <hr class="my-3">
                <div class="text-center small text-muted">
                    Masuk sebagai peran lain:
                    <div class="d-flex justify-content-center flex-wrap gap-2 mt-2">
                        @if ($currentRole !== 'warga')
                            <a href="{{ route('login.warga') }}" class="btn btn-sm btn-outline-primary">Warga</a>
                        @endif
                        @if ($currentRole !== 'admin_kota')
                            <a href="{{ route('login.admin') }}" class="btn btn-sm btn-outline-dark">Admin Kota</a>
                        @endif
                        @if ($currentRole !== 'pekerja_wilayah')
                            <a href="{{ route('login.pekerja') }}" class="btn btn-sm btn-outline-info text-dark">Pekerja Wilayah</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@extends('layouts.app')

@section('title', 'Masuk sebagai Pekerja Wilayah')

@section('content')
    @include('auth.partials.login-card', [
        'currentRole' => 'pekerja_wilayah',
        'icon' => 'bi-tools',
        'iconClass' => 'text-info',
        'badgeClass' => 'text-bg-info',
        'roleBadge' => 'Petugas Lapangan Kelurahan',
        'heading' => 'Masuk sebagai Pekerja Wilayah',
        'subtitle' => 'Portal penanganan pengaduan lapangan sesuai kelurahan tugas',
        'action' => route('login.pekerja.store'),
        'emailPlaceholder' => 'pekerja@sipandu.test',
        'buttonClass' => 'btn-info text-dark',
        'buttonLabel' => 'Masuk sebagai Pekerja Wilayah',
        'showRegisterLink' => false,
    ])
@endsection

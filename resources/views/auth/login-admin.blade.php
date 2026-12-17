@extends('layouts.app')

@section('title', 'Masuk sebagai Admin Kota')

@section('content')
    @include('auth.partials.login-card', [
        'currentRole' => 'admin_kota',
        'icon' => 'bi-shield-check',
        'iconClass' => 'text-dark',
        'badgeClass' => 'text-bg-dark',
        'roleBadge' => 'Administrator Kota',
        'heading' => 'Masuk sebagai Admin Kota',
        'subtitle' => 'Portal verifikasi pengaduan, disposisi wilayah, dan master data',
        'action' => route('login.admin.store'),
        'emailPlaceholder' => 'admin@sipandu.test',
        'buttonClass' => 'btn-dark',
        'buttonLabel' => 'Masuk sebagai Admin Kota',
        'showRegisterLink' => false,
    ])
@endsection

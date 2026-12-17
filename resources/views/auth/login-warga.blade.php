@extends('layouts.app')

@section('title', 'Masuk sebagai Warga')

@section('content')
    @include('auth.partials.login-card', [
        'currentRole' => 'warga',
        'icon' => 'bi-person-circle',
        'iconClass' => 'text-primary',
        'badgeClass' => 'text-bg-primary',
        'roleBadge' => 'Portal Warga',
        'heading' => 'Masuk sebagai Warga',
        'subtitle' => 'Laporkan masalah lingkungan dan pantau penanganan tiket Anda',
        'action' => route('login.warga.store'),
        'emailPlaceholder' => 'warga@contoh.id',
        'buttonClass' => 'btn-primary',
        'buttonLabel' => 'Masuk sebagai Warga',
        'showRegisterLink' => true,
    ])
@endsection

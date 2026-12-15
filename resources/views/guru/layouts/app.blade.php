<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kuis Saya') · Guru Locking Quiz</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    @include('admin.partials.style')
</head>
<body>
@php $guru = auth()->user(); @endphp
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-logo">@include('admin.partials.icon', ['name' => 'lock'])</div>
            <div>
                <b>LOCKING QUIZ</b>
                <small>Panel Guru</small>
            </div>
            <button type="button" class="menu-close" data-sidebar-tutup aria-label="Tutup menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>

        <nav class="nav">
            <div class="nav-label">Menu</div>
            <a href="{{ route('guru.dashboard') }}" class="{{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">
                @include('admin.partials.icon', ['name' => 'users']) Kelas
            </a>
            <a href="{{ route('guru.mapel.index') }}" class="{{ request()->routeIs('guru.mapel.*') ? 'active' : '' }}">
                @include('admin.partials.icon', ['name' => 'image']) Mata Pelajaran
            </a>
            <a href="{{ route('guru.kuis.index') }}" class="{{ request()->routeIs('guru.kuis.*', 'guru.soal.*') ? 'active' : '' }}">
                @include('admin.partials.icon', ['name' => 'book']) Kuis Saya
            </a>
        </nav>

        <div class="sidebar-foot">
            <a href="{{ route('guru.akun.password') }}" class="user-box user-link {{ request()->routeIs('guru.akun.*') ? 'active' : '' }}"
               title="Akun saya (ganti password)">
                <div class="avatar">{{ mb_strtoupper(mb_substr($guru->name ?? 'G', 0, 1)) }}</div>
                <div class="user-teks">
                    <b>{{ $guru->name }}</b>
                    <small>{{ $guru->email }}</small>
                </div>
                <span class="user-gear">@include('admin.partials.icon', ['name' => 'gear'])</span>
            </a>
            <form method="POST" action="{{ route('guru.logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">
                    @include('admin.partials.icon', ['name' => 'logout']) Logout
                </button>
            </form>
        </div>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-tutup></div>

    <main class="main">
        <div class="mobile-bar">
            <button type="button" class="menu-btn" data-sidebar-buka aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
            <div class="mobile-brand">
                <b>LOCKING QUIZ</b>
                <small>Panel Guru</small>
            </div>
        </div>
        <header class="topbar">
            <div>
                <h1>@yield('heading')</h1>
                @hasSection('subheading')
                    <p>@yield('subheading')</p>
                @endif
            </div>
            <div class="actions">@yield('actions')</div>
        </header>

        <section class="content">
            @include('admin.partials.flash')
            @yield('content')
        </section>
    </main>
</div>
@include('admin.partials.konfirmasi')
@stack('scripts')
</body>
</html>

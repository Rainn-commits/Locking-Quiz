<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kuis Saya') · Guru Locking Quiz</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@php $guru = auth()->user(); @endphp
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">@include('admin.partials.icon', ['name' => 'lock'])</div>
            <div>
                <b>LOCKING QUIZ</b>
                <small>Panel Guru</small>
            </div>
        </div>

        <nav class="nav">
            <div class="nav-label">Menu</div>
            <a href="{{ route('guru.dashboard') }}" class="{{ request()->routeIs('guru.dashboard', 'guru.kuis.*', 'guru.soal.*') ? 'active' : '' }}">
                @include('admin.partials.icon', ['name' => 'book']) Kuis Saya
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="user-box">
                <div class="avatar">{{ mb_strtoupper(mb_substr($guru->name ?? 'G', 0, 1)) }}</div>
                <div>
                    <b>{{ $guru->name }}</b>
                    <small>{{ $guru->email }}</small>
                </div>
            </div>
            <form method="POST" action="{{ route('guru.logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">
                    @include('admin.partials.icon', ['name' => 'logout']) Logout
                </button>
            </form>
        </div>
    </aside>

    <main class="main">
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
</body>
</html>

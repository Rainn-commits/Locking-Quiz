@extends('guru.layouts.app')

@section('title', 'Kelas')
@section('heading', '')
@section('subheading', '')

@section('content')
@php
    $adaFilter = $filter['q'] !== '' || $filter['jurusan_id'] || $filter['tingkat_id'];
    $warna = ['ungu', 'koral', 'navy'];
@endphp

<style>
    .kelas-hero {
        position: relative; overflow: hidden; isolation: isolate;
        text-align: center; color: #fff; border-radius: 20px;
        padding: 34px 24px 30px; margin-bottom: 20px;
        background: linear-gradient(120deg, var(--navy) 0%, var(--ungu) 55%, var(--koral) 100%);
        box-shadow: 0 12px 30px rgba(31,37,71,.22);
    }
    .kelas-hero::before, .kelas-hero::after {
        content: ""; position: absolute; z-index: -1; border-radius: 50%;
        background: rgba(255,255,255,.14);
    }
    .kelas-hero::before { width: 220px; height: 220px; left: -60px; top: -110px; }
    .kelas-hero::after { width: 260px; height: 260px; right: -70px; bottom: -150px; }
    .kelas-hero .titik {
        position: absolute; z-index: -1; right: 9%; top: 22px; width: 90px; height: 60px; opacity: .35;
        background-image: radial-gradient(#fff 1.5px, transparent 1.5px); background-size: 12px 12px;
    }
    .kelas-hero .titik.kiri { right: auto; left: 8%; top: auto; bottom: 18px; }
    .kelas-hero .hero-ikon {
        width: 54px; height: 54px; margin: 0 auto 12px; border-radius: 16px;
        display: grid; place-items: center;
        background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35);
        box-shadow: 0 6px 18px rgba(31,37,71,.15);
    }
    .kelas-hero .hero-ikon svg { width: 26px; height: 26px; }
    .kelas-hero .tanggal {
        display: inline-block; margin-bottom: 6px; font-size: 12px; font-weight: 500;
        letter-spacing: .4px; opacity: .9;
    }
    .kelas-hero h2 { font-size: 24px; font-weight: 700; text-shadow: 0 2px 10px rgba(31,37,71,.18); }
    .kelas-hero p { margin: 6px 0 0; opacity: .92; }
    .kelas-hero .total {
        display: inline-flex; align-items: center; gap: 8px; margin-top: 16px;
        padding: 7px 18px; border-radius: 999px; font-weight: 600; font-size: 13px;
        background: #fff; color: var(--navy);
        box-shadow: 0 6px 16px rgba(31,37,71,.15);
    }
    .kelas-hero .total svg { width: 16px; height: 16px; color: var(--koral-tua); }

    @media (max-width: 640px) {
        .kelas-hero { padding: 26px 16px 24px; }
        .kelas-hero h2 { font-size: 20px; }
        .kelas-hero .titik { display: none; }
    }

    .kelas-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-start;
        gap: 10px;
    }
    .kelas-toolbar select {
        flex: 0 0 auto;
        min-width: 145px;
    }
    .kelas-toolbar input[name="q"] {
        flex: 1 1 220px;
        min-width: 180px;
        text-align: left !important;
    }
    .kelas-toolbar .btn {
        flex: 0 0 auto;
        white-space: nowrap;
    }
    .kelas-toolbar .btn-tambah-kelas {
        margin-left: auto;
    }

    @media (max-width: 640px) {
        .kelas-toolbar select,
        .kelas-toolbar input[name="q"] {
            flex: 1 1 100%;
            width: 100%;
            min-width: 0;
        }
        .kelas-toolbar .btn-tambah-kelas {
            margin-left: 0;
        }
    }

    .topbar { text-align: center; justify-content: center; }
    .topbar > div:first-child { flex: 1; }

    .kelas-grid {
        display: grid;
        gap: 20px;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    }
    .kelas-card {
        position: relative; overflow: hidden; text-decoration: none !important; color: var(--teks);
        background: #fff; border: 1px solid var(--garis); border-radius: 18px;
        box-shadow: 0 2px 6px rgba(31,37,71,.05), 0 8px 24px rgba(31,37,71,.06);
        display: flex; flex-direction: column;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .kelas-card:hover {
        transform: translateY(-5px); border-color: var(--aksen);
        box-shadow: 0 14px 32px rgba(31,37,71,.14);
    }
    .kelas-card .kepala {
        position: relative; height: 92px; overflow: hidden;
        background: linear-gradient(135deg, var(--aksen) 0%, var(--aksen-2) 100%);
    }
    .kelas-card .kepala::before, .kelas-card .kepala::after {
        content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.16);
    }
    .kelas-card .kepala::before { width: 120px; height: 120px; right: -30px; top: -50px; }
    .kelas-card .kepala::after { width: 70px; height: 70px; left: 18px; bottom: -40px; }
    .kelas-card .tingkat {
        position: absolute; top: 12px; left: 14px; z-index: 1;
        padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600;
        background: var(--navy);
        color: #fff;
        letter-spacing: .3px;
    }
    .kelas-card .ikon {
        position: relative; z-index: 1; width: 62px; height: 62px; margin: -31px auto 0;
        border-radius: 18px; display: grid; place-items: center;
        background: #fff; color: var(--aksen); border: 4px solid #fff;
        box-shadow: 0 6px 16px rgba(31,37,71,.14);
        transition: transform .2s ease;
    }
    .kelas-card:hover .ikon { transform: scale(1.06) rotate(-4deg); }
    .kelas-card .ikon svg { width: 28px; height: 28px; }
    .kelas-card .isi {
        padding: 12px 18px 16px; text-align: center;
        display: flex; flex-direction: column; align-items: center; gap: 8px; flex: 1;
    }
    .kelas-card h3 { font-size: 17px; font-weight: 700; line-height: 1.3; }
    .kelas-card .jurusan {
        padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500;
        background: var(--aksen-muda); color: var(--aksen);
    }
    .kelas-card .kaki {
        display: flex; align-items: center; justify-content: space-between; gap: 6px;
        padding: 12px 14px; border-top: 1px dashed var(--garis); margin-top: auto;
        flex-wrap: wrap;
    }
    .kelas-card .siswa { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--abu); }
    .kelas-card .siswa b { color: var(--teks); }
    .kelas-card .siswa svg { width: 16px; height: 16px; }
    .kelas-card .buka {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 6px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;
        background: var(--aksen-muda); color: var(--aksen);
        transition: background .2s ease, color .2s ease;
    }
    .kelas-card .buka span { transition: transform .2s ease; }
    .kelas-card .buka:hover { background: var(--aksen); color: #fff; text-decoration: none; }
    .kelas-card .buka:hover span { transform: translateX(3px); }
    .kelas-card .kaki .btn { transition: background .2s ease, color .2s ease; }
    .kelas-card .kaki .btn:hover { background: var(--ungu-tua); color: #fff; filter: none; }
    .kelas-card.ungu { --aksen: var(--ungu-tua); --aksen-2: var(--ungu); --aksen-muda: var(--ungu-muda); }
    .kelas-card.koral { --aksen: var(--koral-tua); --aksen-2: var(--koral); --aksen-muda: #ffece8; }
    .kelas-card.navy { --aksen: var(--navy); --aksen-2: var(--navy-2); --aksen-muda: #e8eaf5; }
</style>

<div class="kelas-hero">
    <span class="titik"></span>
    <span class="titik kiri"></span>
    <div class="hero-ikon">@include('admin.partials.icon', ['name' => 'teacher'])</div>
    <span class="tanggal">{{ now()->translatedFormat('l, j F Y') }}</span>
    <h2>Selamat datang, {{ auth()->user()->name }}</h2>
    <p>Kelas mana yang ingin Anda kelola hari ini?</p>
    <span class="total">@include('admin.partials.icon', ['name' => 'layers']) {{ $kelas->total() }} kelas tersedia</span>
</div>

<div class="card">
    <form method="GET" class="toolbar kelas-toolbar">
        <select name="jurusan_id" class="input" style="width:auto" onchange="this.form.submit()">
            <option value="">Semua Jurusan</option>
            @foreach ($daftarJurusan as $j)
                <option value="{{ $j->id }}" @selected($filter['jurusan_id'] == $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>

        <select name="tingkat_id" class="input" style="width:auto" onchange="this.form.submit()">
            <option value="">Semua Tingkat</option>
            @foreach ($daftarTingkat as $t)
                <option value="{{ $t->id }}" @selected($filter['tingkat_id'] == $t->id)>Kelas {{ $t->romawi }}</option>
            @endforeach
        </select>

        <input type="search" name="q" value="{{ $filter['q'] }}" class="input grow" placeholder="Cari nama kelas…">

        <button type="submit" class="btn btn-navy">
            @include('admin.partials.icon', ['name' => 'search']) Cari
        </button>

        @if ($adaFilter)
            <a href="{{ route('guru.dashboard') }}" class="btn">Reset</a>
        @endif

        <a href="{{ route('guru.kelas.create') }}" class="btn btn-primary btn-tambah-kelas">
            @include('admin.partials.icon', ['name' => 'plus']) Tambah Kelas
        </a>
    </form>

    @if ($kelas->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'inbox'])
            @if ($adaFilter)
                Tidak ada kelas yang cocok.
            @else
                Belum ada kelas.
                <div style="margin-top:12px">
                    <a href="{{ route('guru.kelas.create') }}" class="btn btn-primary">
                        @include('admin.partials.icon', ['name' => 'plus']) Tambah Kelas
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="card-body">
            <div class="kelas-grid">
                @foreach ($kelas as $k)
                    <div class="kelas-card {{ $warna[($k->jurusan_id ?? 0) % count($warna)] }}">
                        <a href="{{ route('guru.kuis.index', ['kelas_id' => $k->id]) }}" style="text-decoration:none;color:inherit">
                            <div class="kepala" @if ($k->image_url) style="background-image:url('{{ $k->image_url }}');background-size:cover;background-position:center" @endif>
                                @if ($k->tingkat)
                                    <span class="tingkat">Kelas {{ $k->tingkat->romawi }}</span>
                                @endif
                            </div>
                            <div class="ikon">@include('admin.partials.icon', ['name' => 'users'])</div>
                            <div class="isi">
                                <h3>{{ $k->nama }}</h3>
                                <span class="jurusan">{{ $k->jurusan?->nama ?? '-' }}</span>
                            </div>
                        </a>

                        <div class="kaki">
                            <span class="siswa">@include('admin.partials.icon', ['name' => 'users']) <b>{{ $k->siswa_count }}</b> siswa</span>
                            <div style="display:flex;gap:6px;align-items:center">
                                <a href="{{ route('guru.kelas.edit', $k) }}" class="btn btn-sm">Edit</a>
                                <a href="{{ route('guru.kuis.index', ['kelas_id' => $k->id]) }}" class="buka">Lihat kuis <span>&rarr;</span></a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{ $kelas->links('admin.partials.pagination') }}
</div>
@endsection

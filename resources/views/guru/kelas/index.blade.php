@extends('guru.layouts.app')

@section('title', 'Kelas')
@section('heading', 'Pilih Kelas')
@section('subheading', 'Pilih kelas terlebih dahulu, lalu lanjut ke daftar kuis Anda.')


@section('content')
@php
    $adaFilter = $filter['q'] !== '' || $filter['jurusan_id'] || $filter['tingkat_id'];
    $warna = ['ungu', 'koral', 'hijau', 'navy'];
@endphp

<style>
    .kelas-hero {
        text-align: center; color: #fff; border-radius: var(--radius);
        padding: 30px 20px; margin-bottom: 18px;
        background: linear-gradient(135deg, var(--navy) 0%, var(--ungu-tua) 100%);
        box-shadow: var(--bayang);
    }
    .kelas-hero h2 { font-size: 22px; font-weight: 700; }
    .kelas-hero p { margin: 6px 0 0; opacity: .85; }
    .kelas-hero .total {
        display: inline-block; margin-top: 14px; padding: 5px 16px; border-radius: 999px;
        background: rgba(255,255,255,.16); font-weight: 600; font-size: 13px;
    }
    .kelas-toolbar { justify-content: center; }
    .topbar { text-align: center; justify-content: center; }
    .topbar > div:first-child { flex: 1; }
    .kelas-grid { display: grid; gap: 18px; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); }
    .kelas-card {
        position: relative; overflow: hidden; text-align: center; text-decoration: none !important;
        color: var(--teks); background: #eceef2; border: 1px solid #d5d8e0;
        border-radius: var(--radius); box-shadow: var(--bayang);
        padding: 28px 18px 22px; display: flex; flex-direction: column; align-items: center; gap: 6px;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .kelas-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 5px; background: var(--aksen); }
    .kelas-card:hover { transform: translateY(-4px); border-color: #b9bdca; background: #e4e7ed; box-shadow: 0 10px 28px rgba(31,37,71,.14); }
    .kelas-card .ikon {
        width: 60px; height: 60px; border-radius: 18px; display: grid; place-items: center;
        background: #d9dce4; color: #4a5068; margin-bottom: 6px;
    }
    .kelas-card .ikon svg { width: 28px; height: 28px; }
    .kelas-card h3 { font-size: 18px; font-weight: 700; }
    .kelas-card .jurusan { color: #5f657d; font-size: 13px; }
    .kelas-card .siswa {
        margin-top: 8px; padding: 4px 14px; border-radius: 999px; font-size: 12px; font-weight: 600;
        background: #d9dce4; color: #4a5068;
    }
    .kelas-card .buka { margin-top: 12px; font-size: 13px; font-weight: 600; color: #4a5068; }
    .kelas-card.ungu  { --aksen: var(--ungu-tua);  --aksen-muda: var(--ungu-muda); }
    .kelas-card.koral { --aksen: var(--koral-tua); --aksen-muda: #ffece8; }
    .kelas-card.hijau { --aksen: var(--hijau);     --aksen-muda: var(--hijau-muda); }
    .kelas-card.navy  { --aksen: var(--navy-2);    --aksen-muda: #e8eaf5; }
</style>

<div class="kelas-hero">
    <h2>Selamat datang, {{ auth()->user()->name }}</h2>
    <p>Kelas mana yang ingin Anda kelola hari ini?</p>
    <span class="total">{{ $kelas->total() }} kelas tersedia</span>
</div>

<div class="card">
    <form method="GET" class="toolbar kelas-toolbar">
        <input type="search" name="q" value="{{ $filter['q'] }}" class="input grow" placeholder="Cari nama kelas…" style="text-align:center">
        <select name="jurusan_id" class="input" style="width:auto" onchange="this.form.submit()">
            <option value="">Semua jurusan</option>
            @foreach ($daftarJurusan as $j)
                <option value="{{ $j->id }}" @selected($filter['jurusan_id'] == $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
        <select name="tingkat_id" class="input" style="width:auto" onchange="this.form.submit()">
            <option value="">Semua tingkat</option>
            @foreach ($daftarTingkat as $t)
                <option value="{{ $t->id }}" @selected($filter['tingkat_id'] == $t->id)>Kelas {{ $t->romawi }}</option>
            @endforeach
        </select>
        <button class="btn btn-navy">@include('admin.partials.icon', ['name' => 'search']) Cari</button>
        @if ($adaFilter)
            <a href="{{ route('guru.dashboard') }}" class="btn">Reset</a>
        @endif
    </form>

    @if ($kelas->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'inbox'])
            {{ $adaFilter ? 'Tidak ada kelas yang cocok.' : 'Belum ada kelas. Hubungi admin untuk menambahkan kelas.' }}
        </div>
    @else
        <div class="card-body">
            <div class="kelas-grid">
                @foreach ($kelas as $k)
                    <a href="{{ route('guru.kuis.index', ['kelas_id' => $k->id]) }}"
                       class="kelas-card {{ $warna[($k->jurusan_id ?? 0) % count($warna)] }}">
                        <div class="ikon">@include('admin.partials.icon', ['name' => 'users'])</div>
                        <h3>{{ $k->nama }}</h3>
                        <span class="jurusan">{{ $k->jurusan?->nama ?? '—' }}</span>
                        <span class="siswa">{{ $k->siswa_count }} siswa</span>
                        <span class="buka">Lihat kuis →</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{ $kelas->links('admin.partials.pagination') }}
</div>
@endsection

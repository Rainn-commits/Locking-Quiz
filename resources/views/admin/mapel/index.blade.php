@extends('admin.layouts.app')

@section('title', 'Mata Pelajaran')
@section('heading', 'Mata Pelajaran')
@section('subheading', 'Daftar mapel yang bisa dipilih guru saat membuat kuis, beserta gambar banner di aplikasi siswa.')

@section('actions')
    <a href="{{ route('admin.mapel.create') }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Tambah Mapel</a>
@endsection

@section('content')
<style>
    .mapel-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; }
    .mapel-kartu { overflow: hidden; display: flex; flex-direction: column; }
    .mapel-banner {
        position: relative; aspect-ratio: 16 / 7; background: linear-gradient(120deg, var(--navy), var(--ungu));
        display: grid; place-items: center; color: rgba(255,255,255,.75);
    }
    .mapel-banner img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .mapel-banner::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, transparent 40%, rgba(31,37,71,.65)); }
    .mapel-banner b { position: absolute; left: 14px; bottom: 10px; z-index: 1; color: #fff; font-size: 16px; }
    .mapel-banner .tanpa { font-size: 12px; z-index: 1; margin-bottom: 18px; display: flex; align-items: center; gap: 6px; }
    .mapel-banner .tanpa svg { width: 16px; height: 16px; }
    .mapel-isi { padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    .mapel-isi .actions { display: flex; gap: 6px; }
</style>

@if ($mapel->isEmpty())
    <div class="card">
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'inbox'])
            Belum ada mata pelajaran. Klik "Tambah Mapel" untuk membuat.
        </div>
    </div>
@else
    <div class="mapel-grid">
        @foreach ($mapel as $m)
            <div class="card mapel-kartu">
                <div class="mapel-banner">
                    @if ($m->image_url)
                        <img src="{{ $m->image_url }}" alt="Banner {{ $m->name }}">
                    @else
                        <span class="tanpa">@include('admin.partials.icon', ['name' => 'upload']) Belum ada gambar banner</span>
                    @endif
                    <b>{{ $m->name }}</b>
                </div>
                <div class="mapel-isi">
                    <span class="badge {{ $m->jumlah_kuis ? 'badge-ungu' : 'badge-kuning' }}">{{ $m->jumlah_kuis }} kuis</span>
                    <div class="actions">
                        <a href="{{ route('admin.mapel.edit', $m) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'edit']) Edit</a>
                        <form method="POST" action="{{ route('admin.mapel.destroy', $m) }}" class="inline"
                              onsubmit="return confirm('Hapus mata pelajaran {{ addslashes($m->name) }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" @disabled($m->jumlah_kuis > 0)
                                    @style(['opacity:.45;cursor:not-allowed' => $m->jumlah_kuis > 0])
                                    title="{{ $m->jumlah_kuis > 0 ? 'Masih dipakai kuis' : 'Hapus mapel' }}">
                                @include('admin.partials.icon', ['name' => 'trash'])
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

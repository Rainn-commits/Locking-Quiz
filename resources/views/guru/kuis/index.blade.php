@extends('guru.layouts.app')

@section('title', 'Kuis Saya')
@section('heading', 'Kuis Saya')
@section('subheading', isset($kelas) && $kelas ? 'Kelas ' . $kelas->nama . ' · pilih kuis untuk melihat atau mengedit soalnya.' : 'Pilih kuis untuk melihat, menambah, atau mengedit soalnya.')

@section('actions')
    <a href="{{ route('guru.dashboard') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Pilih Kelas</a>
    @if ($kelasBisaDihapus ?? false)
        <form method="POST" action="{{ route('guru.kelas.destroy', $kelas) }}" class="inline"
              data-konfirmasi="Hapus kelas &quot;{{ $kelas->nama }}&quot;?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger" title="Hapus kelas" aria-label="Hapus kelas {{ $kelas->nama }}">@include('admin.partials.icon', ['name' => 'trash']) Hapus Kelas</button>
        </form>
    @endif
    <a href="{{ route('guru.kuis.create', array_filter(['kelas_id' => $kelas?->id])) }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Buat Kuis</a>
@endsection

@php
    $tgl = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y, H:i') : '—';
@endphp

@section('content')
@if ($tanpaKelas > 0)
    <style>
        .alert-ikon { display: inline-flex; width: 20px; height: 20px; flex-shrink: 0; margin-top: 1px; }
        .alert-ikon svg { width: 100%; height: 100%; }
    </style>
    <div class="alert alert-error" style="margin-bottom:16px;align-items:flex-start">
        <span class="alert-ikon">@include('admin.partials.icon', ['name' => 'shield'])</span>
        <span>{{ $tanpaKelas }} kuis Anda belum punya kelas tujuan, jadi tidak terlihat oleh siswa mana pun.
        Klik tombol edit pada kuis bertanda <b>Belum ada kelas</b> lalu pilih kelasnya.</span>
    </div>
@endif
<div class="card">
    <form method="GET" class="toolbar">
        @if ($kelas)<input type="hidden" name="kelas_id" value="{{ $kelas->id }}">@endif
        <input type="search" name="q" value="{{ $q }}" class="input grow" placeholder="Cari judul kuis…">
        <button class="btn btn-navy">@include('admin.partials.icon', ['name' => 'search']) Cari</button>
        @if ($q !== '')
            <a href="{{ route('guru.kuis.index', array_filter(['kelas_id' => $kelas?->id])) }}" class="btn">Reset</a>
        @endif
    </form>

    @if ($kuis->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'inbox'])
            @if ($q !== '')
                Tidak ada kuis yang cocok.
            @elseif ($kelas)
                Belum ada kuis untuk kelas {{ $kelas->nama }}.
            @else
                Anda belum memiliki kuis.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>#</th><th>Judul</th><th>Mapel</th><th>Kelas</th><th>Soal</th><th>Jadwal</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                @foreach ($kuis as $i => $k)
                    <tr>
                        <td class="muted">{{ $kuis->firstItem() + $i }}</td>
                        <td>
                            <b>{{ $k->title }}</b>
                            <span class="sub">Dibuat {{ $tgl($k->created_at) }}</span>
                        </td>
                        <td>{{ $k->subject }}</td>
                        <td>@include('guru.kuis.partials.label-kelas', ['daftar' => $k->kelas])</td>
                        <td>{{ $k->questions_count }}</td>
                        <td>
                            @php $jadwal = $kelas ? $k->jadwalUntukKelas($kelas->id) : null; @endphp
                            @if ($jadwal)
                                {{-- Dibuka dari halaman kelas: tampilkan jadwal yang berlaku untuk kelas itu --}}
                                @if ($jadwal['start_at']) {{ $tgl($jadwal['start_at']) }} @endif
                            @elseif ($k->punyaJadwalPerKelas())
                                <span class="badge badge-ungu" style="white-space:nowrap" title="Tiap kelas punya jadwal sendiri, lihat di Pengaturan Ujian">Jadwal per kelas</span>
                            @elseif ($k->start_at)
                                {{ $tgl($k->start_at) }}
                            @endif
                            @if ($k->duration_minutes)
                                <span class="sub">{{ $k->duration_minutes }} menit</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $k->status === 'published' ? 'badge-hijau' : 'badge-kuning' }}">{{ $daftarStatus[$k->status] ?? $k->status }}</span>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('guru.kuis.show', $k) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'list']) Soal</a>
                                <a href="{{ route('guru.kuis.hasil', [$k] + array_filter(['kelas_id' => $kelas?->id])) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'layers']) Hasil</a>
                                <a href="{{ route('guru.kuis.edit', $k) }}" class="btn btn-sm" title="Edit kuis" aria-label="Edit kuis {{ $k->title }}">@include('admin.partials.icon', ['name' => 'edit'])</a>
                                <form method="POST" action="{{ route('guru.kuis.destroy', $k) }}" class="inline"
                                      data-konfirmasi="Hapus kuis &quot;{{ $k->title }}&quot; beserta semua soalnya?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus kuis" aria-label="Hapus kuis {{ $k->title }}">@include('admin.partials.icon', ['name' => 'trash'])</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{ $kuis->links('admin.partials.pagination') }}
</div>
@endsection

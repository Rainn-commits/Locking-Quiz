@extends('guru.layouts.app')

@section('title', 'Kuis Saya')
@section('heading', 'Kuis Saya')
@section('subheading', 'Pilih kuis untuk melihat, menambah, atau mengedit soalnya.')

@php
    $tgl = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y, H:i') : '—';
@endphp

@section('content')
<div class="card">
    <form method="GET" class="toolbar">
        <input type="search" name="q" value="{{ $q }}" class="input grow" placeholder="Cari judul kuis…">
        <button class="btn btn-navy">@include('admin.partials.icon', ['name' => 'search']) Cari</button>
        @if ($q !== '')
            <a href="{{ route('guru.dashboard') }}" class="btn">Reset</a>
        @endif
    </form>

    @if ($kuis->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'inbox'])
            {{ $q !== '' ? 'Tidak ada kuis yang cocok.' : 'Anda belum memiliki kuis.' }}
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>#</th><th>Judul</th><th>Mapel</th><th>Soal</th><th>Jadwal</th><th>Status</th><th class="text-right">Aksi</th></tr>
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
                        <td>{{ $k->questions_count }}</td>
                        <td>
                            {{ $tgl($k->start_at) }}
                            @if ($k->duration_minutes)
                                <span class="sub">{{ $k->duration_minutes }} menit</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $k->status === 'published' ? 'badge-hijau' : 'badge-kuning' }}">{{ $daftarStatus[$k->status] ?? $k->status }}</span>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('guru.kuis.show', $k) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'edit']) Kelola Soal</a>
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

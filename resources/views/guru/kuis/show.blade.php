@extends('guru.layouts.app')

@php
    $tgl = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y, H:i') : '—';
@endphp

@section('title', $kuis->title)
@section('heading', $kuis->title)
@section('subheading', $kuis->subject . ' · ' . $kuis->questions->count() . ' soal')

@section('actions')
    <a href="{{ route('guru.kuis.index') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kuis Saya</a>
    <a href="{{ route('guru.kuis.edit', $kuis) }}" class="btn">@include('admin.partials.icon', ['name' => 'edit']) Edit Info</a>
    <a href="{{ route('guru.kuis.import', $kuis) }}" class="btn">@include('admin.partials.icon', ['name' => 'upload']) Impor CSV</a>
    <a href="{{ route('guru.soal.create', $kuis) }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Tambah Soal</a>
@endsection

@section('content')
@include('guru.kuis.partials.tab', ['aktif' => 'soal'])

<div class="card" style="margin-bottom:18px">
    <div class="card-body">
        <div class="table-wrap">
            <table>
                <tbody>
                <tr><td style="width:200px" class="muted">Kelas</td>
                    <td>@include('guru.kuis.partials.label-kelas', ['daftar' => $kuis->kelas])
                        · <a href="{{ route('guru.kuis.edit', $kuis) }}">Ubah kelas</a></td></tr>
                <tr><td class="muted">Mulai</td><td>{{ $tgl($kuis->start_at) }}</td></tr>
                <tr><td class="muted">Selesai</td><td>{{ $tgl($kuis->end_at) }}</td></tr>
                <tr><td class="muted">Durasi</td><td>{{ $kuis->duration_minutes ? $kuis->duration_minutes . ' menit' : 'Tanpa batas' }}</td></tr>
                <tr><td class="muted">KKM</td><td>{{ $kuis->passing_score }}</td></tr>
                <tr><td class="muted">Kode akses</td><td>{!! $kuis->access_code ? '<b style="letter-spacing:2px">' . e($kuis->access_code) . '</b>' : 'Tanpa kode' !!}</td></tr>
                <tr><td class="muted">Acak</td><td>{{ collect([$kuis->shuffle_questions ? 'Soal' : null, $kuis->shuffle_options ? 'Pilihan jawaban' : null])->filter()->implode(' & ') ?: 'Tidak diacak' }}
                    · <a href="{{ route('guru.kuis.pengaturan', $kuis) }}">Ubah pengaturan</a></td></tr>
                @if ($kuis->description)
                    <tr><td class="muted">Deskripsi</td><td>{{ $kuis->description }}</td></tr>
                @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($kuis->status === 'published')
    <div class="alert alert-info">Kuis ini sudah dipublikasikan. Perubahan pada soal langsung berlaku untuk siswa.</div>
@endif

<div class="card">
    <div class="card-body">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin:0 0 12px">
            <h3 style="margin:0">Daftar Soal</h3>
            @if ($kuis->questions->isNotEmpty())
                <div style="display:flex;align-items:center;gap:10px">
                    <span class="badge badge-ungu">{{ $kuis->questions->count() }} soal · Total {{ $kuis->questions->sum(fn ($s) => max(1, (int) $s->points)) }} poin</span>
                    {{-- Satu tombol saja: di halaman edit guru tinggal pindah nomor soal --}}
                    <a href="{{ route('guru.soal.edit', [$kuis, $kuis->questions->first()]) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'edit']) Edit Soal</a>
                </div>
            @endif
        </div>
        @forelse ($kuis->questions as $n => $soal)
            <div style="padding:14px 0;border-top:1px solid var(--garis);display:flex;gap:16px;justify-content:space-between;align-items:flex-start">
                <div style="min-width:0">
                    <div><b>{{ $n + 1 }}.</b> {{ $soal->prompt }}
                        <span class="badge badge-kuning" style="margin-left:6px;white-space:nowrap">{{ max(1, (int) $soal->points) }} poin</span></div>
                    @if ($soal->image_url)
                        <img src="{{ $soal->image_url }}" alt="Gambar soal {{ $n + 1 }}" style="max-width:280px;margin-top:8px;border-radius:8px">
                    @endif
                    <ol type="A" style="margin:8px 0 0 22px">
                        @foreach ($soal->options as $opsi)
                            <li @if ($opsi->is_correct) style="font-weight:600;color:#17734d" @endif>
                                {{ $opsi->option_text }}
                                @if ($opsi->image_url)
                                    <div><img src="{{ $opsi->image_url }}" alt="Gambar pilihan {{ chr(65 + $loop->index) }}" style="max-width:160px;margin-top:6px;border-radius:8px"></div>
                                @endif
                                @if ($opsi->is_correct)
                                    <span class="badge badge-hijau">Jawaban benar</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
                <div class="actions" style="flex-shrink:0">
                    <form method="POST" action="{{ route('guru.soal.destroy', [$kuis, $soal]) }}" class="inline"
                          data-konfirmasi="Hapus soal nomor {{ $n + 1 }}? Tindakan ini tidak bisa dibatalkan.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger">@include('admin.partials.icon', ['name' => 'trash']) Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="empty">
                @include('admin.partials.icon', ['name' => 'inbox'])
                Kuis ini belum memiliki soal.
            </div>
        @endforelse
    </div>
</div>
@endsection

@extends('admin.layouts.app')

@section('title', 'Siswa Banned')
@section('heading', 'Siswa Banned')
@section('subheading', 'Siswa yang diblokir otomatis oleh Smart Lock System karena melebihi batas pelanggaran.')

@section('actions')
    @if ($banned->total() > 0)
        <form method="POST" action="{{ route('admin.banned.unlock-all') }}" class="inline"
              data-konfirmasi="Unlock SEMUA siswa yang diblokir ({{ $banned->total() }} siswa)?">
            @csrf
            <button class="btn btn-success">@include('admin.partials.icon', ['name' => 'unlock']) Unlock Semua</button>
        </form>
    @endif
@endsection

@section('content')
<style>
    .token-baru { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; padding: 18px 20px; margin-bottom: 18px;
        border-radius: 16px; background: var(--hijau-muda); border: 1.5px solid var(--hijau); }
    .token-baru .kode { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: 30px; font-weight: 800;
        letter-spacing: 6px; color: var(--teks); background: #fff; padding: 8px 16px; border-radius: 12px; border: 1px dashed var(--hijau); }
    .token-baru .ket { flex: 1; min-width: 220px; font-size: 13.5px; line-height: 1.6; }
    .token-aktif { display: inline-flex; align-items: center; gap: 6px; font-family: ui-monospace, Consolas, monospace;
        font-weight: 700; letter-spacing: 2px; font-size: 13px; padding: 4px 10px; border-radius: 8px; background: var(--ungu-muda); }
    .token-aktif small { font-family: inherit; letter-spacing: 0; font-weight: 500; color: var(--abu); }
</style>

<div class="alert alert-info">
    <div>
        <div style="margin-bottom:4px">Ada dua cara membuka blokir siswa:</div>
        <div><b>Unlock</b>: langsung membuka blokir dan mereset jumlah pelanggaran siswa menjadi 0.</div>
        <div><b>Buat Token</b>: menerbitkan kode 6 karakter (berlaku {{ \App\Models\UnlockToken::TTL_MINUTES }} menit) yang dimasukkan siswa sendiri di aplikasi untuk membuka kuncinya.</div>
    </div>
</div>

@if ($baru = session('token_baru'))
    <div class="token-baru" role="status">
        <span class="kode" id="kode-token">{{ $baru['token'] }}</span>
        <div class="ket">
            <b>Token unlock untuk {{ $baru['nama'] }}</b><br>
            Berikan kode ini ke siswa untuk dimasukkan di aplikasi. Berlaku sampai pukul {{ $baru['berlaku'] }} dan hanya bisa dipakai sekali.
        </div>
        <button type="button" class="btn btn-sm" id="salin-token">Salin Kode</button>
    </div>
@endif

<div class="card">
    <form method="GET" class="toolbar">
        <input type="search" name="q" value="{{ $q }}" class="input grow" placeholder="Cari nama, email, atau NIS…">
        <button class="btn btn-navy">@include('admin.partials.icon', ['name' => 'search']) Cari</button>
        @if ($q !== '')
            <a href="{{ route('admin.banned.index') }}" class="btn">Reset</a>
        @endif
    </form>

    @if ($banned->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'check'])
            {{ $q !== '' ? 'Tidak ada siswa banned yang cocok.' : 'Tidak ada siswa yang sedang diblokir.' }}
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Siswa</th><th>NIS/NISN</th><th>Kelas</th><th>Pelanggaran</th><th>Diblokir</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                @foreach ($banned as $s)
                    <tr>
                        <td>
                            <b>{{ $s->nama_lengkap ?? $s->name }}</b>
                            <span class="sub">{{ $s->email ?? '—' }}</span>
                        </td>
                        <td>{{ $s->nis ?? '—' }}</td>
                        <td>{{ $s->kelas ?? '—' }}</td>
                        <td><span class="badge badge-merah">{{ $s->jumlah_pelanggaran }}x pelanggaran</span></td>
                        <td>
                            {{ $s->banned_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                            <span class="sub">{{ $s->banned_at?->diffForHumans() }}</span>
                        </td>
                        <td>
                            <div class="actions">
                                @if ($t = $tokenAktif->get($s->id))
                                    <span class="token-aktif" title="Token aktif, belum dipakai">{{ $t->token }} <small>s/d {{ $t->expires_at->translatedFormat('H:i') }}</small></span>
                                @endif
                                <form method="POST" action="{{ route('admin.banned.token', $s->id) }}" class="inline"
                                      data-konfirmasi="Buat token unlock untuk {{ $s->nama_lengkap ?? $s->name }}?{{ $tokenAktif->has($s->id) ? ' Token lama akan dibatalkan.' : '' }}">
                                    @csrf
                                    <button class="btn btn-sm">@include('admin.partials.icon', ['name' => 'key']) {{ $tokenAktif->has($s->id) ? 'Token Baru' : 'Buat Token' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.banned.unlock', $s->id) }}" class="inline"
                                      data-konfirmasi="Unlock {{ $s->nama_lengkap ?? $s->name }}?">
                                    @csrf
                                    <button class="btn btn-success btn-sm">@include('admin.partials.icon', ['name' => 'unlock']) Unlock</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{ $banned->links('admin.partials.pagination') }}
</div>

<script>
    (function () {
        var tombol = document.getElementById('salin-token');
        var kode = document.getElementById('kode-token');
        if (!tombol || !kode) return;
        tombol.addEventListener('click', function () {
            navigator.clipboard.writeText(kode.textContent.trim()).then(function () {
                tombol.textContent = 'Tersalin';
                setTimeout(function () { tombol.textContent = 'Salin Kode'; }, 1500);
            });
        });
    })();
</script>
@endsection

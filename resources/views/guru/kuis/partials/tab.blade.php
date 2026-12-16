@php
    $tabAktif = $aktif ?? '';
    $daftarTab = [
        'soal'       => ['Soal', 'list', route('guru.kuis.show', $kuis)],
        'pengaturan' => ['Pengaturan Ujian', 'key', route('guru.kuis.pengaturan', $kuis)],
        'hasil'      => ['Hasil & Pantau', 'layers', route('guru.kuis.hasil', $kuis)],
    ];
@endphp
<style>
    .kuis-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        margin-bottom: 18px;
    }
    .kuis-tab {
        display: inline-flex; gap: 4px; padding: 4px; border-radius: 12px;
        background: #fff; border: 1px solid var(--garis); box-shadow: var(--bayang);
        overflow-x: auto; max-width: 100%;
    }
    .kuis-tab a {
        display: inline-flex; align-items: center; gap: 8px; white-space: nowrap;
        padding: 8px 14px; border-radius: 9px; font-weight: 600; font-size: 13px;
        color: var(--abu); text-decoration: none;
    }
    .kuis-tab a svg { width: 16px; height: 16px; }
    .kuis-tab a:hover { background: var(--ungu-muda); color: var(--ungu-tua); }
    .kuis-tab a.aktif { background: var(--navy); color: #fff; }
    .kuis-status { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .kuis-status form { margin: 0; }
    .tombol-status svg { width: 16px; height: 16px; }
    .tombol-status.terbit { background: var(--hijau); color: #fff; }
    .tombol-status.terbit .saat-sorot { display: none; }
    .tombol-status.terbit:hover { background: var(--merah-muda); color: var(--merah); filter: none; }
    .tombol-status.terbit:hover .saat-biasa { display: none; }
    .tombol-status.terbit:hover .saat-sorot { display: inline-flex; align-items: center; gap: 6px; }
    .tombol-status.terbit .saat-biasa { display: inline-flex; align-items: center; gap: 6px; }
</style>
<div class="kuis-bar">
    <nav class="kuis-tab" aria-label="Bagian kuis">
        @foreach ($daftarTab as $kunci => [$label, $ikon, $url])
            <a href="{{ $url }}" class="{{ $tabAktif === $kunci ? 'aktif' : '' }}" @if ($tabAktif === $kunci) aria-current="page" @endif>
                @include('admin.partials.icon', ['name' => $ikon]) {{ $label }}
            </a>
        @endforeach
    </nav>

    <div class="kuis-status">
        @if ($kuis->status === 'published')
            <form method="POST" action="{{ route('guru.kuis.tutup', $kuis) }}"
                  data-konfirmasi="Tutup kuis ini? Siswa tidak bisa membuka atau melanjutkan kuis sampai dipublikasikan lagi.">
                @csrf
                <button type="submit" class="btn tombol-status terbit" title="Klik untuk menutup kuis" aria-label="Kuis dipublikasikan. Klik untuk menutup kuis">
                    <span class="saat-biasa">@include('admin.partials.icon', ['name' => 'check']) Dipublikasikan</span>
                    <span class="saat-sorot">@include('admin.partials.icon', ['name' => 'lock']) Tutup Kuis</span>
                </button>
            </form>
        @else
            <form method="POST" action="{{ route('guru.kuis.publish', $kuis) }}"
                  data-konfirmasi="Publikasikan kuis ini? Siswa akan bisa mengerjakannya sesuai jadwal.">
                @csrf
                <button type="submit" class="btn tombol-status">@include('admin.partials.icon', ['name' => 'check']) Publikasikan</button>
            </form>
        @endif
    </div>
</div>

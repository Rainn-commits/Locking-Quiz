@if ($daftar->isEmpty())
    <span class="badge badge-merah" style="white-space:nowrap" title="Belum terlihat oleh siswa mana pun. Pilih kelasnya lewat Edit Info.">Belum ada kelas</span>
@elseif ($daftar->count() > 3)
    <span class="badge badge-ungu" style="white-space:nowrap" title="{{ $daftar->pluck('nama')->implode(', ') }}">{{ $daftar->count() }} kelas</span>
@else
    @foreach ($daftar as $k)
        <span class="badge badge-ungu" style="white-space:nowrap">{{ $k->nama }}</span>
    @endforeach
@endif

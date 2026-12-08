@if ($daftar->isEmpty())
    <span class="badge badge-kuning" style="white-space:nowrap" title="Kuis lama tanpa kelas tujuan: terlihat oleh semua siswa">Semua kelas</span>
@elseif ($daftar->count() > 3)
    <span class="badge badge-ungu" style="white-space:nowrap" title="{{ $daftar->pluck('nama')->implode(', ') }}">{{ $daftar->count() }} kelas</span>
@else
    @foreach ($daftar as $k)
        <span class="badge badge-ungu" style="white-space:nowrap">{{ $k->nama }}</span>
    @endforeach
@endif

@php
    $dipilih = collect(old('kelas_ids', $kelasDipilih ?? []))->map(fn ($v) => (int) $v)->all();
    $tingkatList = $daftarKelas->pluck('tingkat')->filter()->unique('id')->sortBy('angka')->values();
    $jurusanList = $daftarKelas->pluck('jurusan')->filter()->unique('id')->sortBy('nama')->values();
    $sel = $daftarKelas->groupBy(fn ($k) => $k->jurusan_id . '-' . $k->tingkat_id);
@endphp
<style>
    .pk-wrap { border: 1px solid var(--garis); border-radius: 14px; overflow-x: auto; }
    .pk-wrap.is-invalid { border-color: var(--merah); }
    .pk-tabel { width: 100%; border-collapse: collapse; font-size: 13px; }
    .pk-tabel th, .pk-tabel td { padding: 10px 12px; border-bottom: 1px solid var(--garis); text-align: left; vertical-align: middle; }
    .pk-tabel tr:last-child td { border-bottom: 0; }
    .pk-tabel thead th { background: var(--latar); font-weight: 600; white-space: nowrap; }
    .pk-tabel th button, .pk-tabel td.jurusan button {
        border: 0; background: none; padding: 0; font: inherit; font-weight: 600; color: inherit; cursor: pointer;
        display: inline-flex; align-items: center; gap: 6px;
    }
    .pk-tabel th button:hover, .pk-tabel td.jurusan button:hover { color: var(--ungu-tua); }
    .pk-tabel td.jurusan { min-width: 120px; }
    .pk-tabel td.jurusan small { display: block; color: var(--abu); font-weight: 400; }
    .pk-nomor { display: flex; gap: 6px; }
    .pk-nomor label {
        position: relative; width: 34px; height: 34px; border-radius: 10px; cursor: pointer;
        display: grid; place-items: center; font-weight: 600; user-select: none;
        border: 1px solid var(--garis); background: #fff; color: var(--abu);
        transition: background .15s ease, border-color .15s ease, color .15s ease;
    }
    .pk-nomor label:hover { border-color: var(--ungu); color: var(--ungu-tua); }
    .pk-nomor input { position: absolute; opacity: 0; pointer-events: none; }
    .pk-nomor label:has(input:checked) { background: var(--ungu-tua); border-color: var(--ungu-tua); color: #fff; }
    .pk-nomor label:has(input:focus-visible) { outline: 3px solid rgba(123,127,224,.35); outline-offset: 1px; }
    .pk-kosong { color: var(--garis); }
    .pk-bawah { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-top: 8px; font-size: 12px; }
    .pk-info { color: var(--abu); }
    .pk-info b { color: var(--teks); }
    .pk-bawah button { border: 0; background: none; font: inherit; font-size: 12px; font-weight: 600; color: var(--ungu-tua); cursor: pointer; white-space: nowrap; }
</style>

<div class="field">
    <label>Kelas yang mengerjakan</label>

    @if ($daftarKelas->isEmpty())
        <div class="alert alert-info" style="margin:0">Belum ada data kelas. Minta admin menambahkan kelas terlebih dahulu.</div>
    @else
        <div class="pk-wrap @error('kelas_ids') is-invalid @enderror @error('kelas_ids.*') is-invalid @enderror" id="pilih-kelas">
            <table class="pk-tabel">
                <thead>
                <tr>
                    <th>Jurusan</th>
                    @foreach ($tingkatList as $t)
                        <th><button type="button" data-pilih="tingkat-{{ $t->id }}" title="Pilih semua kelas {{ $t->romawi }}">Kelas {{ $t->romawi }}</button></th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @foreach ($jurusanList as $j)
                    <tr>
                        <td class="jurusan">
                            <button type="button" data-pilih="jurusan-{{ $j->id }}" title="Pilih semua kelas {{ $j->nama }}">{{ $j->nama }}</button>
                        </td>
                        @foreach ($tingkatList as $t)
                            <td>
                                @php $isi = ($sel[$j->id . '-' . $t->id] ?? collect())->sortBy('nomor'); @endphp
                                @if ($isi->isEmpty())
                                    <span class="pk-kosong">—</span>
                                @else
                                    <div class="pk-nomor">
                                        @foreach ($isi as $k)
                                            <label title="{{ $k->nama }}">
                                                <input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}"
                                                       data-tingkat="tingkat-{{ $t->id }}" data-jurusan="jurusan-{{ $j->id }}" data-nama="{{ $k->nama }}"
                                                       aria-label="{{ $k->nama }}" @checked(in_array($k->id, $dipilih, true))>
                                                {{ $k->nomor }}
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="pk-bawah">
            <span class="pk-info" id="pk-info"></span>
            <button type="button" id="pk-hapus">Kosongkan pilihan</button>
        </div>
    @endif

    <span class="hint">Klik angka rombel untuk memilih. Klik nama jurusan atau "Kelas X/XI/XII" untuk memilih satu baris/kolom sekaligus.</span>
    @error('kelas_ids') <span class="error">{{ $message }}</span> @enderror
    @error('kelas_ids.*') <span class="error">{{ $message }}</span> @enderror
</div>

@push('scripts')
<script>
(function () {
    const kotak = document.getElementById('pilih-kelas');
    if (!kotak) return;
    const semua = Array.from(kotak.querySelectorAll('input[name="kelas_ids[]"]'));
    const info = document.getElementById('pk-info');

    function perbarui() {
        const dipilih = semua.filter(i => i.checked).map(i => i.dataset.nama);
        info.innerHTML = dipilih.length
            ? '<b>' + dipilih.length + ' kelas dipilih:</b> ' + dipilih.join(', ')
            : 'Belum ada kelas dipilih';
        document.getElementById('pk-hapus').hidden = dipilih.length === 0;
    }

    kotak.addEventListener('change', perbarui);
    kotak.querySelectorAll('[data-pilih]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const kunci = btn.dataset.pilih;
            const grup = semua.filter(i => i.dataset.tingkat === kunci || i.dataset.jurusan === kunci);
            const semuaTercentang = grup.every(i => i.checked);
            grup.forEach(i => i.checked = !semuaTercentang);
            perbarui();
        });
    });
    document.getElementById('pk-hapus').addEventListener('click', function () {
        semua.forEach(i => i.checked = false);
        perbarui();
    });
    perbarui();
})();
</script>
@endpush

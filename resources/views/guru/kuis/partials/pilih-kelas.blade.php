@php
    $dipilih = collect(old('kelas_ids', $kelasDipilih ?? []))->map(fn ($v) => (int) $v)->all();
@endphp
<style>
    .pilih-kelas { border: 1px solid var(--garis); border-radius: 14px; overflow: hidden; }
    .pilih-kelas.is-invalid { border-color: var(--merah); }
    .pk-grup + .pk-grup { border-top: 1px solid var(--garis); }
    .pk-kepala {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding: 9px 14px; background: var(--latar); font-weight: 600; font-size: 13px;
    }
    .pk-kepala button {
        border: 0; background: none; color: var(--ungu-tua); font: inherit; font-size: 12px;
        font-weight: 600; cursor: pointer; padding: 2px 4px;
    }
    .pk-isi { display: flex; flex-wrap: wrap; gap: 8px; padding: 12px 14px; }
    .pk-isi label {
        display: inline-flex; align-items: center; gap: 7px; cursor: pointer; user-select: none;
        padding: 7px 12px; border: 1px solid var(--garis); border-radius: 999px; font-size: 13px; font-weight: 500;
        transition: background .15s ease, border-color .15s ease;
    }
    .pk-isi label:hover { border-color: var(--ungu); }
    .pk-isi label:has(input:checked) { background: var(--ungu-muda); border-color: var(--ungu); color: var(--ungu-tua); }
    .pk-isi input { accent-color: var(--ungu-tua); margin: 0; }
    .pk-info { font-size: 12px; color: var(--abu); margin-top: 6px; }
</style>

<div class="field">
    <label>Kelas yang mengerjakan</label>

    @if ($daftarKelas->isEmpty())
        <div class="alert alert-info" style="margin:0">Belum ada data kelas. Minta admin menambahkan kelas terlebih dahulu.</div>
    @else
        <div class="pilih-kelas @error('kelas_ids') is-invalid @enderror @error('kelas_ids.*') is-invalid @enderror" id="pilih-kelas">
            @foreach ($daftarKelas as $tingkat => $kelasTingkat)
                <div class="pk-grup">
                    <div class="pk-kepala">
                        <span>{{ $tingkat }}</span>
                        <button type="button" data-semua>Pilih semua</button>
                    </div>
                    <div class="pk-isi">
                        @foreach ($kelasTingkat as $k)
                            <label>
                                <input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}" @checked(in_array($k->id, $dipilih, true))>
                                {{ $k->nama }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="pk-info" id="pk-info"></div>
    @endif

    <span class="hint">Hanya siswa di kelas yang dipilih yang bisa melihat dan mengerjakan kuis ini.</span>
    @error('kelas_ids') <span class="error">{{ $message }}</span> @enderror
    @error('kelas_ids.*') <span class="error">{{ $message }}</span> @enderror
</div>

@push('scripts')
<script>
(function () {
    const kotak = document.getElementById('pilih-kelas');
    if (!kotak) return;
    const info = document.getElementById('pk-info');

    function perbarui() {
        const n = kotak.querySelectorAll('input:checked').length;
        info.textContent = n ? n + ' kelas dipilih' : 'Belum ada kelas dipilih';
        kotak.querySelectorAll('.pk-grup').forEach(function (g) {
            const semua = g.querySelectorAll('input');
            const cek = g.querySelectorAll('input:checked');
            g.querySelector('[data-semua]').textContent = cek.length === semua.length ? 'Batal pilih' : 'Pilih semua';
        });
    }

    kotak.addEventListener('change', perbarui);
    kotak.querySelectorAll('[data-semua]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = btn.closest('.pk-grup').querySelectorAll('input');
            const semuaTercentang = Array.from(input).every(i => i.checked);
            input.forEach(i => i.checked = !semuaTercentang);
            perbarui();
        });
    });
    perbarui();
})();
</script>
@endpush

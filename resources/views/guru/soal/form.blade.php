@extends('guru.layouts.app')

@php $edit = $soal->exists; @endphp

@section('title', ($edit ? 'Soal Nomor ' : 'Tambah Soal Nomor ') . $nomor)
@section('heading', $edit ? 'Soal Nomor ' . $nomor : 'Tambah Soal Nomor ' . $nomor)
@section('subheading', $kuis->title . ' · ' . $kuis->subject)

@section('actions')
    <a href="{{ route('guru.kuis.show', $kuis) }}" class="btn" data-pindah>@include('admin.partials.icon', ['name' => 'back']) Kembali ke Kuis</a>
@endsection

@section('content')
<style>
    .nomor-soal { display: flex; align-items: center; gap: 8px; }
    .nomor-soal .geser { flex-shrink: 0; width: 34px; height: 34px; border-radius: 10px; border: 1px solid var(--garis);
        background: #fff; color: var(--abu); display: grid; place-items: center; cursor: pointer; padding: 0; }
    .nomor-soal .geser:hover { background: var(--ungu-muda); color: var(--ungu-tua); }
    .nomor-soal .geser svg { width: 16px; height: 16px; }
    .nomor-soal .jalur { display: flex; gap: 8px; overflow-x: auto; scroll-behavior: smooth; padding: 4px 2px; flex: 1; scrollbar-width: thin; }
    .nomor-soal .no { flex-shrink: 0; min-width: 42px; height: 42px; padding: 0 10px; border-radius: 12px;
        display: grid; place-items: center; font-weight: 600; text-decoration: none;
        border: 1.5px solid var(--garis); background: #fff; color: var(--teks); transition: background .15s, border-color .15s; }
    .nomor-soal .no:hover { border-color: var(--ungu); background: var(--ungu-muda); text-decoration: none; }
    .nomor-soal .no.aktif { background: var(--ungu-tua); border-color: var(--ungu-tua); color: #fff; }
    .nomor-soal .no.tambah { border-style: dashed; color: var(--ungu-tua); }
    .nomor-soal .no.tambah.aktif { border-style: solid; color: #fff; }
    .nomor-soal .no svg { width: 18px; height: 18px; }
    .nomor-info { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 10px; }
    .nomor-info h3 { margin: 0; font-size: 15px; }

    .soal-grid { display: grid; grid-template-columns: minmax(0, 1fr) 260px; gap: 20px; align-items: start; }
    @media (max-width: 980px) { .soal-grid { grid-template-columns: 1fr; } }
    .blok-judul { display: flex; align-items: center; gap: 10px; margin: 0 0 14px; }
    .blok-judul .bulat { width: 30px; height: 30px; border-radius: 10px; display: grid; place-items: center;
        background: var(--ungu-muda); color: var(--ungu-tua); font-weight: 700; font-size: 13px; }
    .blok-judul h3 { margin: 0; font-size: 15px; }
    .blok-judul .hint { margin-left: auto; color: var(--abu); font-size: 12px; }
    textarea.teks-soal { min-height: 130px; font-size: 15px; line-height: 1.6; resize: vertical; }

    .unggah { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1.5px dashed var(--garis);
        border-radius: 12px; background: var(--latar); cursor: pointer; transition: border-color .15s, background .15s; }
    .unggah:hover { border-color: var(--ungu); background: var(--ungu-muda); }
    .unggah .ikon-unggah { width: 36px; height: 36px; border-radius: 10px; background: #fff; color: var(--ungu-tua);
        display: grid; place-items: center; flex-shrink: 0; }
    .unggah .ikon-unggah svg { width: 18px; height: 18px; }
    .unggah b { display: block; font-size: 13px; }
    .unggah span { font-size: 12px; color: var(--abu); }
    .unggah input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .unggah.kecil { padding: 8px 10px; gap: 10px; }
    .unggah.kecil .ikon-unggah { width: 28px; height: 28px; }
    .gambar-lama, .pratinjau { display: flex; align-items: center; gap: 12px; margin-bottom: 8px;
        padding: 8px; border: 1px solid var(--garis); border-radius: 12px; background: #fff; }
    .gambar-lama img, .pratinjau img { width: 120px; height: 84px; border-radius: 8px; object-fit: cover; flex-shrink: 0;
        border: 1px solid var(--garis); transition: opacity .15s, filter .15s; }
    .gambar-info { display: flex; flex-direction: column; gap: 6px; min-width: 0; flex: 1; }
    .gambar-info b { font-size: 13px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .gambar-info small { font-size: 12px; color: var(--abu); }
    .gambar-lama input[type=checkbox] { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .tombol-gambar { align-self: flex-start; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;
        padding: 6px 12px; border-radius: 8px; font-size: 12.5px; font-weight: 600; border: 0;
        background: var(--merah-muda); color: var(--merah); font-family: inherit; }
    .tombol-gambar:hover { background: var(--merah); color: #fff; }
    .tombol-gambar svg { width: 14px; height: 14px; }
    .gambar-lama .saat-hapus, .gambar-lama .catatan-hapus { display: none; }
    .gambar-lama:has(input:checked) { border-color: var(--merah); background: var(--merah-muda); }
    .gambar-lama:has(input:checked) img { opacity: .3; filter: grayscale(1); }
    .gambar-lama:has(input:checked) .saat-normal, .gambar-lama:has(input:checked) .catatan-biasa { display: none; }
    .gambar-lama:has(input:checked) .saat-hapus, .gambar-lama:has(input:checked) .catatan-hapus { display: inline-flex; }
    .gambar-lama:has(input:checked) .catatan-hapus { color: var(--merah); font-weight: 600; }
    .gambar-lama:has(input:checked) .tombol-gambar { background: #fff; color: var(--teks); border: 1px solid var(--garis); }
    .pratinjau[hidden], .unggah[hidden] { display: none; }
    .pratinjau { border-color: var(--ungu); background: var(--ungu-muda); }

    .opsi { border: 1.5px solid var(--garis); border-radius: 14px; padding: 12px 14px; margin-top: 10px;
        transition: border-color .15s, background .15s; }
    .opsi:has(input[type=radio]:checked) { border-color: var(--hijau); background: var(--hijau-muda); }
    .opsi-baris { display: flex; align-items: center; gap: 12px; }
    .opsi .huruf { width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center;
        font-weight: 700; background: var(--ungu-muda); color: var(--ungu-tua); }
    .opsi:has(input[type=radio]:checked) .huruf { background: var(--hijau); color: #fff; }
    .opsi .input { background: #fff; }
    .pilih-benar { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; cursor: pointer;
        padding: 7px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 600;
        border: 1.5px solid var(--garis); background: #fff; color: var(--abu); }
    .pilih-benar input { accent-color: var(--hijau); margin: 0; }
    .opsi:has(input[type=radio]:checked) .pilih-benar { border-color: var(--hijau); color: var(--hijau); }
    .opsi-gambar { margin: 10px 0 0 46px; display: flex; flex-direction: column; gap: 6px; }

    .samping .card-body { display: flex; flex-direction: column; gap: 14px; }
    .poin-input { font-size: 22px; font-weight: 700; text-align: center; }
    .samping .tombol-simpan { width: 100%; }
    /* Penanda ada perubahan yang belum disimpan */
    .catatan-simpan { display: none; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: #a46b00;
        background: var(--kuning-muda); border-radius: 10px; padding: 8px 10px; }
    .catatan-simpan::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #f59e0b; flex-shrink: 0; }
    .ada-perubahan .catatan-simpan { display: flex; }
    .ada-perubahan .tombol-utama { box-shadow: 0 0 0 4px rgba(244, 132, 111, .25); }
    .nomor-soal .no { position: relative; }
    .nomor-soal .no.belum-simpan::after { content: ""; position: absolute; top: -3px; right: -3px; width: 11px; height: 11px;
        border-radius: 50%; background: #f59e0b; border: 2px solid #fff; }
    .ps-aksi { display: flex; flex-direction: column; gap: 10px; margin-top: 24px; }
    .ps-aksi .btn { width: 100%; padding: 12px 16px; border-radius: 999px; font-size: 14.5px; font-weight: 700; justify-content: center; }
    .ps-simpan { background: var(--koral); color: #fff; }
    .ps-buang { background: var(--merah-muda); color: var(--merah); }
    .tips { font-size: 12px; color: var(--abu); line-height: 1.6; margin: 0; padding-left: 18px; }
</style>

@if ($kuis->status === 'published')
    <div class="alert alert-info">Kuis ini sudah dipublikasikan. Perubahan pada soal langsung berlaku untuk siswa.</div>
@endif

<div class="card" style="margin-bottom:18px">
    <div class="card-body">
        <div class="nomor-info">
            <h3>Nomor Soal</h3>
            <span class="badge badge-ungu">{{ $daftarSoal->count() }} soal · Total {{ $daftarSoal->sum(fn ($s) => max(1, (int) $s->points)) }} poin</span>
        </div>
        <div class="nomor-soal">
            <button type="button" class="geser" data-geser="-1" aria-label="Geser ke kiri">@include('admin.partials.icon', ['name' => 'back'])</button>
            <div class="jalur" id="jalur-soal">
                @foreach ($daftarSoal as $n => $q)
                    <a href="{{ route('guru.soal.edit', [$kuis, $q->id]) }}"
                       class="no {{ $edit && $soal->id === $q->id ? 'aktif' : '' }}"
                       title="Soal {{ $n + 1 }} · {{ max(1, (int) $q->points) }} poin">{{ $n + 1 }}</a>
                @endforeach
                <a href="{{ route('guru.soal.create', $kuis) }}" class="no tambah {{ $edit ? '' : 'aktif' }}"
                   title="Tambah soal baru" aria-label="Tambah soal baru">@include('admin.partials.icon', ['name' => 'plus'])</a>
            </div>
            <button type="button" class="geser" data-geser="1" aria-label="Geser ke kanan" style="transform:scaleX(-1)">@include('admin.partials.icon', ['name' => 'back'])</button>
        </div>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" novalidate id="form-soal"
      data-ada-error="{{ $errors->any() ? '1' : '0' }}"
      action="{{ $edit ? route('guru.soal.update', [$kuis, $soal]) : route('guru.soal.store', $kuis) }}">
    @csrf
    {{-- Diisi saat guru memilih "Simpan & Pindah": setelah disimpan, langsung ke halaman ini --}}
    <input type="hidden" name="lanjut_ke" id="lanjut-ke" value="">
    @if ($edit) @method('PUT') @endif

    <div class="soal-grid">
        <div>
            <div class="card" style="margin-bottom:18px">
                <div class="card-body">
                    <div class="blok-judul">
                        <span class="bulat">{{ $nomor }}</span>
                        <h3>Pertanyaan</h3>
                    </div>
                    <div class="field">
                        <textarea id="prompt" name="prompt" aria-label="Teks soal" class="input teks-soal @error('prompt') is-invalid @enderror"
                                  placeholder="Tulis pertanyaan di sini…" required>{{ old('prompt', $soal->prompt) }}</textarea>
                        @error('prompt') <span class="error">{{ $message }}</span> @enderror
                    </div>

                    <div class="field" style="margin-bottom:0">
                        @if ($edit && $soal->image_url)
                            <div class="gambar-lama">
                                <img src="{{ $soal->image_url }}" alt="Gambar soal saat ini">
                                <div class="gambar-info">
                                    <b class="catatan-biasa">Gambar tersimpan</b>
                                    <b class="catatan-hapus">Akan dihapus saat disimpan</b>
                                    <label class="tombol-gambar">
                                        <input type="checkbox" name="remove_image" value="1" {{ old('remove_image') ? 'checked' : '' }}>
                                        <span class="saat-normal">@include('admin.partials.icon', ['name' => 'trash']) Hapus gambar</span>
                                        <span class="saat-hapus">Batal hapus</span>
                                    </label>
                                </div>
                            </div>
                        @endif
                        <label class="unggah">
                            <span class="ikon-unggah">@include('admin.partials.icon', ['name' => 'image'])</span>
                            <span>
                                <b data-nama-file>{{ $edit && $soal->image_url ? 'Ganti gambar soal' : 'Tambah gambar soal (opsional)' }}</b>
                                <span>jpg, png, atau webp · maksimal 2 MB</span>
                            </span>
                            <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp">
                        </label>
                        <div class="pratinjau" data-pratinjau hidden>
                            <img alt="Pratinjau gambar yang dipilih">
                            <div class="gambar-info">
                                <b data-pratinjau-nama></b>
                                <small>Belum disimpan</small>
                                <button type="button" class="tombol-gambar" data-batal-pilih>@include('admin.partials.icon', ['name' => 'trash']) Batalkan gambar ini</button>
                            </div>
                        </div>
                        @error('image') <span class="error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="blok-judul">
                        <span class="bulat">@include('admin.partials.icon', ['name' => 'list'])</span>
                        <h3>Pilihan Jawaban</h3>
                        <span class="hint">Isi minimal 2 (maksimal {{ $max }}), klik "Benar" pada jawaban yang tepat</span>
                    </div>

                    @foreach ($opsi as $i => $o)
                        @php $huruf = chr(65 + $i); @endphp
                        <div class="opsi">
                            <div class="opsi-baris">
                                <span class="huruf">{{ $huruf }}</span>
                                @if ($o['id'])
                                    <input type="hidden" name="options[{{ $i }}][id]" value="{{ $o['id'] }}">
                                @endif
                                <input name="options[{{ $i }}][text]" value="{{ $o['text'] }}" maxlength="255"
                                       class="input @error('options.' . $i . '.text') is-invalid @enderror"
                                       placeholder="Tulis pilihan {{ $huruf }}" aria-label="Teks pilihan {{ $huruf }}">
                                <label class="pilih-benar">
                                    <input type="radio" name="correct" value="{{ $i }}" @checked((string) $correct === (string) $i)>
                                    Benar
                                </label>
                            </div>
                            <div class="opsi-gambar">
                                @if ($o['image_url'])
                                    <div class="gambar-lama">
                                        <img src="{{ $o['image_url'] }}" alt="Gambar pilihan {{ $huruf }} saat ini">
                                        <div class="gambar-info">
                                            <b class="catatan-biasa">Gambar tersimpan</b>
                                            <b class="catatan-hapus">Akan dihapus saat disimpan</b>
                                            <label class="tombol-gambar">
                                                <input type="checkbox" name="options[{{ $i }}][remove_image]" value="1" @checked($o['remove_image'])>
                                                <span class="saat-normal">@include('admin.partials.icon', ['name' => 'trash']) Hapus gambar</span>
                                                <span class="saat-hapus">Batal hapus</span>
                                            </label>
                                        </div>
                                    </div>
                                @endif
                                <label class="unggah kecil">
                                    <span class="ikon-unggah">@include('admin.partials.icon', ['name' => 'image'])</span>
                                    <span><b data-nama-file>{{ $o['image_url'] ? 'Ganti gambar pilihan ' . $huruf : 'Gambar pilihan ' . $huruf . ' (opsional)' }}</b></span>
                                    <input type="file" name="options[{{ $i }}][image]" accept=".jpg,.jpeg,.png,.webp"
                                           aria-label="Gambar pilihan {{ $huruf }}">
                                </label>
                                <div class="pratinjau" data-pratinjau hidden>
                                    <img alt="Pratinjau gambar yang dipilih">
                                    <div class="gambar-info">
                                        <b data-pratinjau-nama></b>
                                        <small>Belum disimpan</small>
                                        <button type="button" class="tombol-gambar" data-batal-pilih>@include('admin.partials.icon', ['name' => 'trash']) Batalkan gambar ini</button>
                                    </div>
                                </div>
                                @error('options.' . $i . '.text') <span class="error">{{ $message }}</span> @enderror
                                @error('options.' . $i . '.image') <span class="error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    @endforeach

                @error('options') <span class="error">{{ $message }}</span> @enderror
                @error('correct') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="explanation">Alasan / Pembahasan <span class="muted">(opsional)</span></label>
                <span class="hint">Ditampilkan ke siswa di halaman pembahasan, setelah jadwal kuis berakhir. Jelaskan kenapa jawaban yang benar itu benar.</span>
                <textarea id="explanation" name="explanation" rows="4" maxlength="2000"
                          class="input @error('explanation') is-invalid @enderror"
                          placeholder="Contoh: Lawan dari kata rajin adalah malas.">{{ old('explanation', $soal->explanation) }}</textarea>
                @error('explanation') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="card" style="margin-top:18px">
                <div class="card-body">
                    <div class="blok-judul">
                        <span class="bulat">@include('admin.partials.icon', ['name' => 'book'])</span>
                        <h3>Pembahasan</h3>
                    </div>
                    <p style="margin:-4px 0 12px;font-size:13px;color:var(--abu);line-height:1.6">Jelaskan kenapa jawaban yang benar itu benar. Siswa melihatnya di halaman pembahasan setelah waktu ujian kelasnya berakhir. Kalau soal diimpor dari CSV, isian ini otomatis terisi dari kolom Pembahasan.</p>
                    <div class="field" style="margin-bottom:0">
                        <textarea id="explanation" name="explanation" rows="4" maxlength="2000" aria-label="Pembahasan"
                                  class="input teks-soal @error('explanation') is-invalid @enderror"
                                  style="min-height:110px"
                                  placeholder="Contoh: Subjek &quot;she&quot; dalam simple present memakai kata kerja berakhiran -es.">{{ old('explanation', $soal->explanation) }}</textarea>
                        @error('explanation') <span class="error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card samping" style="position:sticky;top:20px">
            <div class="card-body">
                <div class="field" style="margin-bottom:0">
                    <label for="points">Poin Soal</label>
                    <input id="points" name="points" type="number" min="1" max="100" step="1" required
                           class="input poin-input @error('points') is-invalid @enderror"
                           value="{{ old('points', $soal->points ?? 1) }}">
                    <span class="hint">1–100. Soal sulit boleh diberi poin lebih besar; nilai akhir tetap 0–100.</span>
                    @error('points') <span class="error">{{ $message }}</span> @enderror
                </div>

                <div class="kotak-simpan" id="kotak-simpan" style="display:flex;flex-direction:column;gap:10px">
                    <span class="catatan-simpan">Ada perubahan belum disimpan</span>
                    <button type="submit" class="btn btn-primary tombol-simpan tombol-utama">
                        @include('admin.partials.icon', ['name' => 'check']) Simpan Soal No. {{ $nomor }}
                    </button>
                </div>
                @if ($edit)
                    <button type="submit" form="hapus-soal" class="btn btn-danger tombol-simpan">
                        @include('admin.partials.icon', ['name' => 'trash']) Hapus Soal
                    </button>
                @endif

                <ul class="tips">
                    <li>Pilihan boleh berupa teks, gambar, atau keduanya.</li>
                    <li>Pilihan yang kosong diabaikan.</li>
                    @unless ($edit)<li>Setelah disimpan, form langsung siap untuk soal berikutnya.</li>@endunless
                </ul>
            </div>
        </div>
    </div>
</form>

@if ($edit)
    <form method="POST" action="{{ route('guru.soal.destroy', [$kuis, $soal]) }}" id="hapus-soal" class="inline"
          data-konfirmasi="Hapus soal nomor {{ $nomor }}? Tindakan ini tidak bisa dibatalkan.">
        @csrf
        @method('DELETE')
        <input type="hidden" name="kembali" value="editor">
    </form>
@endif

<div class="kf-overlay kf-tipe-peringatan" id="ps-overlay" role="dialog" aria-modal="true" aria-labelledby="ps-judul" hidden>
    <div class="kf-modal">
        <div class="kf-ikon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2L12 3zM12 10v5M12 18h.01"/></svg>
        </div>
        <h3 id="ps-judul">Soal No. {{ $nomor }} belum disimpan</h3>
        <p>Perubahan di soal ini akan hilang kalau kamu pindah tanpa menyimpan.</p>
        <div class="ps-aksi">
            <button type="button" class="btn ps-simpan" id="ps-simpan">Simpan &amp; Pindah</button>
            <button type="button" class="btn ps-buang" id="ps-buang">Buang Perubahan</button>
            <button type="button" class="btn kf-batal" id="ps-batal">Batal</button>
        </div>
    </div>
</div>

<script>
    (function () {
        var jalur = document.getElementById('jalur-soal');
        if (jalur) {
            var aktif = jalur.querySelector('.aktif');
            if (aktif) jalur.scrollLeft = aktif.offsetLeft - jalur.clientWidth / 2 + aktif.clientWidth / 2;
            document.querySelectorAll('[data-geser]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    jalur.scrollBy({ left: Number(btn.dataset.geser) * jalur.clientWidth * 0.8 });
                });
            });
        }
        document.querySelectorAll('.unggah input[type=file]').forEach(function (input) {
            var kotak = input.closest('.unggah');
            var judul = kotak.querySelector('[data-nama-file]');
            var judulAwal = judul ? judul.textContent : '';
            var pratinjau = kotak.nextElementSibling && kotak.nextElementSibling.matches('[data-pratinjau]') ? kotak.nextElementSibling : null;
            var url = null;

            function kosongkan() {
                input.value = '';
                if (url) { URL.revokeObjectURL(url); url = null; }
                if (pratinjau) pratinjau.hidden = true;
                kotak.hidden = false;
                if (judul) judul.textContent = judulAwal;
            }

            input.addEventListener('change', function () {
                if (!input.files.length) { kosongkan(); return; }
                var file = input.files[0];
                if (!pratinjau) { if (judul) judul.textContent = file.name; return; }
                if (url) URL.revokeObjectURL(url);
                url = URL.createObjectURL(file);
                pratinjau.querySelector('img').src = url;
                pratinjau.querySelector('[data-pratinjau-nama]').textContent = file.name;
                pratinjau.hidden = false;
                kotak.hidden = true;
            });

            if (pratinjau) {
                pratinjau.querySelector('[data-batal-pilih]').addEventListener('click', kosongkan);
            }
        });

        var form = document.getElementById('form-soal');
        var kotakSimpan = document.getElementById('kotak-simpan');
        var nomorAktif = jalur ? jalur.querySelector('.no.aktif') : null;
        var overlay = document.getElementById('ps-overlay');
        var tujuan = null, sedangKirim = false;

        function potret() {
            var isi = [];
            new FormData(form).forEach(function (nilai, kunci) {
                if (kunci === '_token' || kunci === '_method' || kunci === 'lanjut_ke') return;
                isi.push(kunci + '=' + (nilai instanceof File ? (nilai.name ? 'file:' + nilai.name + ':' + nilai.size : '') : nilai));
            });
            return isi.join('&');
        }

        var awal = potret();
        var adaError = form.dataset.adaError === '1';

        function adaPerubahan() { return adaError || potret() !== awal; }

        function perbaruiTanda() {
            var berubah = adaPerubahan();
            kotakSimpan.classList.toggle('ada-perubahan', berubah);
            if (nomorAktif) nomorAktif.classList.toggle('belum-simpan', berubah);
        }

        form.addEventListener('input', perbaruiTanda);
        form.addEventListener('change', perbaruiTanda);
        document.querySelectorAll('[data-batal-pilih]').forEach(function (b) {
            b.addEventListener('click', function () { setTimeout(perbaruiTanda, 0); });
        });
        form.addEventListener('submit', function () { sedangKirim = true; });
        var formHapus = document.getElementById('hapus-soal');
        if (formHapus) formHapus.addEventListener('submit', function () { sedangKirim = true; });
        perbaruiTanda();

        function bukaModal(href) {
            tujuan = href;
            overlay.hidden = false;
            requestAnimationFrame(function () { overlay.classList.add('buka'); });
            document.body.style.overflow = 'hidden';
            document.getElementById('ps-simpan').focus();
        }
        function tutupModal() {
            overlay.classList.remove('buka');
            setTimeout(function () { overlay.hidden = true; }, 180);
            document.body.style.overflow = '';
            tujuan = null;
        }

        document.querySelectorAll('#jalur-soal a, a[data-pindah]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                if (!adaPerubahan() || a.classList.contains('aktif')) return;
                e.preventDefault();
                bukaModal(a.href);
            });
        });

        document.getElementById('ps-simpan').addEventListener('click', function () {
            document.getElementById('lanjut-ke').value = tujuan;
            tutupModal();
            sedangKirim = true;
            form.requestSubmit ? form.requestSubmit() : form.submit();
        });
        document.getElementById('ps-buang').addEventListener('click', function () {
            var ke = tujuan;
            sedangKirim = true;
            tutupModal();
            window.location.href = ke;
        });
        document.getElementById('ps-batal').addEventListener('click', tutupModal);
        overlay.addEventListener('click', function (e) { if (e.target === overlay) tutupModal(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !overlay.hidden) tutupModal(); });

        window.addEventListener('beforeunload', function (e) {
            if (sedangKirim || !adaPerubahan()) return;
            e.preventDefault();
            e.returnValue = '';
        });
    })();
</script>
@endsection

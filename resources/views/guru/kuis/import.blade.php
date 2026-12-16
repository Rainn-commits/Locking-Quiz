@extends('guru.layouts.app')

@section('title', 'Impor Soal · ' . $quiz->title)
@section('heading', 'Impor Soal')
@section('subheading', $quiz->title . ' · ' . $quiz->subject)

@section('actions')
    <a href="{{ route('guru.kuis.show', $quiz) }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali ke Soal</a>
@endsection

@section('content')
<style>
[hidden] { display: none !important; }
.import-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(260px, 1fr); gap: 20px; align-items: start; }
@media (max-width: 900px) { .import-grid { grid-template-columns: 1fr; } }

.dropzone {
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
    padding: 36px 20px; text-align: center; cursor: pointer;
    border: 2px dashed #c9ccef; border-radius: var(--radius); background: var(--ungu-muda);
    transition: border-color .15s, background .15s;
}
.dropzone:hover, .dropzone.drag { border-color: var(--ungu); background: #e4e7ff; }
.dropzone.has-file { border-style: solid; border-color: var(--ungu); background: #fff; }
.dropzone.is-invalid { border-color: var(--merah); }
.dropzone b { font-size: 15px; word-break: break-all; }
.dropzone small { color: var(--abu); }
.dz-icon {
    width: 52px; height: 52px; border-radius: 14px; margin-bottom: 8px;
    display: grid; place-items: center; background: var(--ungu); color: #fff;
}
.dz-icon svg { width: 26px; height: 26px; }

.preview { margin-top: 18px; border: 1px solid var(--garis); border-radius: 12px; overflow: hidden; }
.preview-head { display: flex; justify-content: space-between; gap: 12px; padding: 12px 16px; background: #fafbff; border-bottom: 1px solid var(--garis); }
.preview table th, .preview table td { padding: 10px 14px; }
.preview tbody { display: block; max-height: 340px; overflow-y: auto; }
.preview thead, .preview tbody tr { display: table; width: 100%; table-layout: fixed; }
.preview th:first-child, .preview td:first-child { width: 48px; }
.preview th:last-child, .preview td:last-child { width: 96px; }
.row-salah { background: #fff7f6; }
.form-actions { margin-top: 16px; }

.opsi-list { display: flex; flex-wrap: wrap; gap: 6px; }
.opsi {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 10px; border-radius: 999px; font-size: 12.5px;
    background: var(--latar); border: 1px solid var(--garis);
}
.opsi b { color: var(--abu); }
.opsi.benar { background: var(--hijau-muda); border-color: #b5e5cd; color: #17734d; font-weight: 600; }
.opsi.benar b { color: #17734d; }
.opsi svg { width: 14px; height: 14px; }

.format-help p { margin: 0 0 10px; }
.format-help ul, .format-help ol { margin: 12px 0; padding-left: 18px; line-height: 1.8; }
.code {
    display: block; padding: 10px 12px; border-radius: 10px;
    background: var(--navy); color: #e4e7ff; font-size: 13px; overflow-x: auto;
}

.csv-errors {
    margin-bottom: 18px; padding: 14px 18px; border-radius: 12px;
    background: var(--merah-muda); color: #b3332b; border: 1px solid #f6c9c5;
}
.csv-errors ul { margin: 8px 0 0; padding-left: 20px; line-height: 1.7; }

.soal-list { margin: 0; padding: 0; list-style: none; counter-reset: soal; }
.soal { padding: 16px 20px; border-bottom: 1px solid var(--garis); counter-increment: soal; }
.soal:last-child { border-bottom: 0; }
.soal-top { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; margin-bottom: 10px; }
.soal-teks { margin: 0; font-weight: 500; }
.soal-teks::before { content: counter(soal) ". "; color: var(--ungu-tua); font-weight: 700; }
.soal-top form { margin: 0; }

.btn:disabled { opacity: .45; cursor: not-allowed; filter: none; }
.preview th:nth-child(2), .preview td:nth-child(2) { width: 38%; }
.soal-alasan {
    margin: 10px 0 0; padding: 8px 12px; border-radius: 10px;
    background: var(--ungu-muda); font-size: 13.5px; white-space: pre-line;
}
</style>

@if (session('csv_errors'))
    <div class="csv-errors">
        <b>Perbaiki baris berikut di file CSV, lalu unggah ulang:</b>
        <ul>
            @foreach (session('csv_errors') as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="import-grid">
    <div class="card">
        <div class="card-head"><h2>Unggah File CSV</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('guru.kuis.import.store', $quiz) }}" enctype="multipart/form-data" id="form-impor">
                @csrf
                <label class="dropzone @error('file') is-invalid @enderror" id="dropzone">
                    <input type="file" name="file" id="file" accept=".csv,text/csv" hidden>
                    <span class="dz-icon">@include('admin.partials.icon', ['name' => 'upload'])</span>
                    <b id="dz-title">Tarik file CSV ke sini</b>
                    <small id="dz-sub">atau klik untuk memilih file (maks. 2 MB)</small>
                </label>
                @error('file') <span class="error">{{ $message }}</span> @enderror

                <div id="preview" class="preview" hidden>
                    <div class="preview-head">
                        <b>Pratinjau</b>
                        <span class="muted" id="preview-info"></span>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>#</th><th>Soal</th><th>Pilihan</th><th>Jawaban</th></tr></thead>
                            <tbody id="preview-body"></tbody>
                        </table>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn" id="btn-batal" hidden>Batal</button>
                    <button type="submit" class="btn btn-primary" id="btn-impor" disabled>
                        @include('admin.partials.icon', ['name' => 'upload']) Impor Soal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Format CSV</h2></div>
        <div class="card-body format-help">
            <ol class="langkah">
                <li>Klik <b>Unduh Template CSV</b> di bawah, lalu buka di Excel atau Google Sheets.</li>
                <li>Template berisi 3 baris <b>contoh</b>. Ganti dengan soalmu sendiri, satu soal per baris. Hapus baris contoh yang tidak dipakai.</li>
                <li>Simpan sebagai <b>CSV</b>, lalu unggah di sebelah kiri.</li>
            </ol>
            <p>Isi tiap kolom:</p>
            <p>Baris pertama berisi judul kolom:</p>
            <code class="code">soal,a,b,c,d,e,jawaban,poin,alasan</code>
            <ul>
                <li><b>Soal</b>: teks pertanyaan.</li>
                <li><b>Pilihan A sampai D</b>: isi minimal 2 pilihan, sisanya boleh dikosongkan.</li>
                <li><b>Jawaban Benar</b>: cukup satu huruf, misalnya <b>B</b>. Huruf itu harus pilihan yang terisi.</li>
                <li><b>Poin</b> (boleh dikosongkan): bobot soal 1–100. Kalau kosong, soal bernilai 1 poin.</li>
                <li><b>alasan</b> (opsional): penjelasan kenapa jawabannya benar, maksimal 2000 karakter. Siswa melihatnya di pembahasan.</li>
            </ul>
           <p class="muted">Judul kolom lain juga diterima: <b>Pertanyaan</b>, <b>Opsi_A</b>–<b>Opsi_E</b>, <b>Jawaban_Benar</b>, <b>Pembahasan</b> atau <b>Penjelasan</b> (untuk alasan). Kolom tambahan seperti No_Soal diabaikan.</p>
            <p class="muted">CSV dari Excel (pemisah <b>;</b>) juga bisa dipakai. Kalau ada satu baris yang salah, tidak ada soal yang disimpan.</p>
            <p class="muted">Kalau satu baris salah, tidak ada soal yang disimpan, dan kamu akan diberi tahu baris mana yang bermasalah. Kolom lain seperti Pembahasan diabaikan.</p>
            <p class="muted">Judul kolom lama (<b>soal,a,b,c,d,jawaban,poin</b>) dan CSV dengan pemisah koma atau titik koma tetap diterima.</p>
            <a href="{{ route('guru.kuis.template') }}" class="btn btn-navy btn-block">
                @include('admin.partials.icon', ['name' => 'download']) Unduh Template CSV
            </a>
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px">
    <div class="card-head">
        <h2>Soal di Kuis Ini</h2>
        <div style="display:flex;align-items:center;gap:10px">
            <span class="badge badge-ungu">{{ $quiz->questions->count() }} soal</span>
            @if ($quiz->questions->isNotEmpty())
                {{-- Satu tombol saja: di halaman edit guru tinggal pindah nomor soal --}}
                <a href="{{ route('guru.soal.edit', [$quiz, $quiz->questions->first()]) }}" class="btn btn-sm" title="Edit soal">
                    @include('admin.partials.icon', ['name' => 'edit']) Edit Soal
                </a>
            @endif
        </div>
    </div>

    @if ($quiz->questions->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'inbox'])
            Belum ada soal. Unggah file CSV untuk menambahkan soal.
        </div>
    @else
        <ol class="soal-list">
            @foreach ($quiz->questions as $soal)
                <li class="soal">
                    <div class="soal-top">
                        <p class="soal-teks">{{ $soal->prompt }}</p>
                        <div class="actions">
                            <form method="POST" action="{{ route('guru.soal.destroy', [$quiz, $soal]) }}"
                                  data-konfirmasi="Hapus soal ini?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" title="Hapus soal">@include('admin.partials.icon', ['name' => 'trash'])</button>
                            </form>
                        </div>
                    </div>

                    <div class="opsi-list">
                        @foreach ($soal->options as $i => $opsi)
                            <span class="opsi {{ $opsi->is_correct ? 'benar' : '' }}">
                                <b>{{ chr(65 + $i) }}</b> {{ $opsi->option_text }}
                                @if ($opsi->is_correct) @include('admin.partials.icon', ['name' => 'check']) @endif
                            </span>
                        @endforeach
                    </div>
                    @if (filled($soal->explanation))
    <p class="soal-alasan"><b>Alasan:</b> {{ $soal->explanation }}</p>
@endif
                </li>
            @endforeach
        </ol>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('file');
    const zone = document.getElementById('dropzone');
    const title = document.getElementById('dz-title');
    const sub = document.getElementById('dz-sub');
    const preview = document.getElementById('preview');
    const body = document.getElementById('preview-body');
    const info = document.getElementById('preview-info');
    const btnImpor = document.getElementById('btn-impor');
    const btnBatal = document.getElementById('btn-batal');

    function parseCsv(text) {
        text = text.replace(/^﻿/, '').replace(/\r\n?/g, '\n');
        const first = text.split('\n')[0] || '';
        const sep = (first.split(';').length > first.split(',').length) ? ';' : ',';
        const rows = []; let row = []; let cell = ''; let q = false;
        for (let i = 0; i < text.length; i++) {
            const c = text[i];
            if (q) {
                if (c === '"' && text[i + 1] === '"') { cell += '"'; i++; }
                else if (c === '"') q = false;
                else cell += c;
            } else if (c === '"') q = true;
            else if (c === sep) { row.push(cell); cell = ''; }
            else if (c === '\n') { row.push(cell); rows.push(row); row = []; cell = ''; }
            else cell += c;
        }
        if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
        return rows.filter(r => r.some(v => v.trim() !== ''));
    }

    function esc(s) {
        return s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    }

    function reset() {
        input.value = '';
        zone.classList.remove('has-file');
        title.textContent = 'Tarik file CSV ke sini';
        sub.textContent = 'atau klik untuk memilih file (maks. 2 MB)';
        preview.hidden = true; btnBatal.hidden = true; btnImpor.disabled = true;
    }

    function show(file) {
        if (!file) return reset();
        zone.classList.add('has-file');
        title.textContent = file.name;
        sub.textContent = (file.size / 1024).toFixed(1) + ' KB · klik untuk mengganti';
        btnBatal.hidden = false;

        const reader = new FileReader();
        reader.onload = () => {
            const rows = parseCsv(String(reader.result));
            const alias = {
                pertanyaan: 'soal', soal_pertanyaan: 'soal', question: 'soal',
                opsi_a: 'a', opsi_b: 'b', opsi_c: 'c', opsi_d: 'd', opsi_e: 'e',
                pilihan_a: 'a', pilihan_b: 'b', pilihan_c: 'c', pilihan_d: 'd', pilihan_e: 'e',
                jawaban_benar: 'jawaban', kunci: 'jawaban', kunci_jawaban: 'jawaban', answer: 'jawaban',
                points: 'poin', bobot: 'poin', skor: 'poin',
                pembahasan: 'alasan', penjelasan: 'alasan', explanation: 'alasan', alasan_jawaban: 'alasan',
            };
            const header = (rows.shift() || []).map(h => {
                const n = h.replace(/^\uFEFF/, '').trim().toLowerCase().replace(/[\s-]+/g, '_');
                return alias[n] || n;
            });
            const col = n => header.indexOf(n);
            const huruf = ['a', 'b', 'c', 'd'];

            if (col('soal') < 0 || col('jawaban') < 0) {
                body.innerHTML = '<tr><td colspan="4" class="error">Header harus berisi kolom "soal" dan "jawaban".</td></tr>';
                info.textContent = '';
                preview.hidden = false; btnImpor.disabled = true;
                return;
            }

            let salah = 0;
            body.innerHTML = rows.map((r, i) => {
                const jawab = (r[col('jawaban')] || '').trim().toLowerCase();
                const opsi = huruf.filter(h => col(h) >= 0 && (r[col(h)] || '').trim() !== '');
                const alasan = col('alasan') >= 0 ? (r[col('alasan')] || '').trim() : '';
                const ok = (r[col('soal')] || '').trim() !== '' && opsi.length >= 2 && opsi.includes(jawab) && alasan.length <= 2000;
                if (!ok) salah++;
                const chips = opsi.map(h =>
                    `<span class="opsi ${h === jawab ? 'benar' : ''}"><b>${h.toUpperCase()}</b> ${esc(r[col(h)].trim())}</span>`
                ).join(' ');
                return `<tr class="${ok ? '' : 'row-salah'}">
                    <td class="muted">${i + 1}</td>
                    <td>${esc((r[col('soal')] || '').trim()) || '<i class="error">kosong</i>'}
    ${alasan ? '<div class="muted" style="font-size:12.5px;margin-top:4px">Alasan: ' + esc(alasan) + '</div>' : ''}</td>
                    <td><div class="opsi-list">${chips}</div></td>
                    <td>${ok ? '<span class="badge badge-hijau">' + jawab.toUpperCase() + '</span>'
                             : '<span class="badge badge-merah">Periksa</span>'}</td>
                </tr>`;
            }).join('');

            info.textContent = rows.length + ' soal' + (salah ? ' · ' + salah + ' soal perlu diperbaiki' : ' · siap diimpor');
            preview.hidden = false;
            btnImpor.disabled = rows.length === 0 || salah > 0;
        };
        reader.readAsText(file);
    }

    input.addEventListener('change', () => show(input.files[0]));
    btnBatal.addEventListener('click', reset);

    ['dragenter', 'dragover'].forEach(e => zone.addEventListener(e, ev => { ev.preventDefault(); zone.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach(e => zone.addEventListener(e, ev => { ev.preventDefault(); zone.classList.remove('drag'); }));
    zone.addEventListener('drop', ev => {
        const f = ev.dataTransfer.files[0];
        if (!f) return;
        const dt = new DataTransfer(); dt.items.add(f); input.files = dt.files;
        show(f);
    });

    document.getElementById('form-impor').addEventListener('submit', () => {
        btnImpor.disabled = true; btnImpor.lastChild.textContent = ' Mengimpor…';
    });
})();
</script>
@endpush

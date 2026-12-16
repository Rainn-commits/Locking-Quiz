@extends('guru.layouts.app')

@section('title', 'Buat Kuis')
@section('heading', 'Buat Kuis')
@section('subheading', 'Buat kuis untuk ulangan harian, lalu tambahkan soalnya.')

@section('actions')
    <a href="{{ route('guru.kuis.index') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali</a>
@endsection

@section('content')
<style>
    .buat-grid { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 18px; align-items: start; }
    .panduan { overflow: hidden; }
    .panduan .kepala {
        padding: 18px 20px; color: #fff;
        background: linear-gradient(120deg, var(--navy) 0%, var(--ungu) 100%);
    }
    .panduan .kepala b { display: flex; align-items: center; gap: 8px; font-size: 15px; }
    .panduan .kepala svg { width: 18px; height: 18px; }
    .panduan .kepala p { margin: 6px 0 0; font-size: 13px; opacity: .9; line-height: 1.5; }
    .panduan .isi { padding: 16px 20px 18px; font-size: 13px; line-height: 1.55; }
    .panduan h3 { font-size: 13px; margin: 0 0 8px; color: var(--navy); }
    .panduan h3 + * { margin-top: 0; }
    .panduan .blok + .blok { margin-top: 16px; padding-top: 14px; border-top: 1px dashed var(--garis); }
    .panduan ul { margin: 0; padding-left: 18px; color: var(--abu); }
    .panduan ul li + li { margin-top: 4px; }
    .panduan ul b { color: var(--teks); }
    .langkah { list-style: none; margin: 0; padding: 0; counter-reset: langkah; }
    .langkah li { position: relative; padding-left: 34px; color: var(--abu); }
    .langkah li + li { margin-top: 10px; }
    .langkah li::before {
        counter-increment: langkah; content: counter(langkah);
        position: absolute; left: 0; top: 0; width: 24px; height: 24px; border-radius: 8px;
        display: grid; place-items: center; font-size: 12px; font-weight: 700;
        background: var(--ungu-muda); color: var(--ungu-tua);
    }
    .langkah li b { display: block; color: var(--teks); }
    .catatan {
        display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border-radius: 12px;
        background: #fff4f1; color: #a5432f; font-size: 12.5px;
    }
    .catatan svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 2px; }
    @media (max-width: 960px) { .buat-grid { grid-template-columns: 1fr; } }
</style>

<div class="buat-grid">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('guru.kuis.store') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="field">
                    <label for="title">Judul Kuis</label>
                    <input id="title" name="title" class="input @error('title') is-invalid @enderror"
                           value="{{ old('title') }}" placeholder="Contoh: Ulangan Harian Bab 1 – Persamaan Linear" required>
                    <span class="hint">Sebutkan bab atau materinya supaya siswa tahu ulangan yang mana.</span>
                    @error('title') <span class="error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="subject">Mata Pelajaran</label>
                    <select id="subject" name="subject" class="input @error('subject') is-invalid @enderror" required>
                    <option value="" disabled @selected(! old('subject'))>Pilih mata pelajaran</option>
                    @foreach ($mapel as $m)
                        <option value="{{ $m }}" @selected(old('subject') === $m)>{{ $m }}</option>
                    @endforeach
                </select>
                    @if (empty($mapel))
                        <span class="hint">Belum ada mata pelajaran. <a href="{{ route('guru.mapel.create') }}">Tambahkan mata pelajaran</a> terlebih dahulu.</span>
                    @else
                        <span class="hint">Gambar banner mapel di aplikasi siswa mengikuti pilihan ini.</span>
                    @endif
                    @error('subject') <span class="error">{{ $message }}</span> @enderror
                </div>

                @include('guru.kuis.partials.pilih-kelas')

                <div class="field">
                    <label for="description">Deskripsi <span class="muted">(opsional)</span></label>
                    <textarea id="description" name="description" rows="4" class="input"
                              placeholder="Contoh: Materi Bab 1 halaman 10–25. Kerjakan dengan jujur, kalkulator tidak diperbolehkan.">{{ old('description') }}</textarea>
                    <span class="hint">Deskripsi ikut dikirim ke aplikasi siswa, jadi bisa dipakai untuk petunjuk ulangan.</span>
                </div>

                <div class="field">
                    <label for="image">Banner Kuis <span class="muted">(opsional)</span></label>
                    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
                           class="input @error('image') is-invalid @enderror">
                    <span class="hint">Opsional. JPG/PNG/WEBP, maks 2 MB. Ditampilkan sebagai banner kuis.</span>
                    @error('image') <span class="error">{{ $message }}</span> @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'check']) Simpan & Lanjut Tambah Soal</button>
                </div>
            </form>
        </div>
    </div>

    <aside class="card panduan">
        <div class="kepala">
            <b>@include('admin.partials.icon', ['name' => 'book']) Khusus Ulangan Harian</b>
            <p>Locking Quiz dipakai untuk ulangan harian per bab atau materi, bukan untuk UTS, UAS, atau ujian sekolah.</p>
        </div>
        <div class="isi">
            <div class="blok">
                <h3>Bentuk soal</h3>
                <ul>
                    <li><b>Pilihan ganda saja</b>, tidak ada soal esai atau isian.</li>
                    <li>Setiap soal punya <b>4 pilihan (A–D)</b> dengan <b>tepat 1 jawaban benar</b>.</li>
                    <li>Soal dan pilihan jawaban boleh berupa teks atau gambar.</li>
                </ul>
            </div>

            <div class="blok">
                <h3>Langkah membuat kuis</h3>
                <ol class="langkah">
                    <li><b>Isi data kuis</b> Judul, mata pelajaran, kelas yang mengerjakan, dan deskripsi di form ini.</li>
                    <li><b>Tambahkan soal</b> Impor sekaligus dari file CSV, atau tambah satu per satu.</li>
                    <li><b>Atur ujian</b> Jadwal, durasi, KKM, kode akses, batas pelanggaran, dan acak soal di tab Pengaturan Ujian.</li>
                    <li><b>Publikasikan</b> Kuis baru terlihat oleh siswa setelah dipublikasikan.</li>
                    <li><b>Pantau & rekap</b> Lihat siswa yang sedang ujian, pelanggaran, dan nilai di tab Hasil & Pantau.</li>
                </ol>
            </div>

            <div class="blok">
                <div class="catatan">
                    @include('admin.partials.icon', ['name' => 'shield'])
                    <span>Siswa mengerjakan lewat aplikasi Locking Quiz yang terkunci. Keluar aplikasi atau screenshot dicatat sebagai pelanggaran, dan siswa terkunci jika melewati batas yang Anda tentukan.</span>
                </div>
            </div>
        </div>
    </aside>
</div>
@endsection

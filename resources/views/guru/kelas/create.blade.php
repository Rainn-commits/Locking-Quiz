@extends('guru.layouts.app')

@section('title', 'Tambah Kelas')
@section('heading', 'Tambah Kelas')
@section('subheading', 'Nama kelas dibuat otomatis dari tingkat, jurusan, dan nomor rombel.')

@section('actions')
    <a href="{{ route('guru.dashboard') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali</a>
@endsection

@section('content')
<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="POST" action="{{ route('guru.kelas.store') }}" enctype="multipart/form-data" novalidate>
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label for="tingkat_id">Tingkat</label>
                    <select id="tingkat_id" name="tingkat_id" class="input @error('tingkat_id') is-invalid @enderror">
                        <option value="">Pilih tingkat</option>
                        @foreach ($daftarTingkat as $t)
                            <option value="{{ $t->id }}" @selected(old('tingkat_id') == $t->id)>Kelas {{ $t->romawi }}</option>
                        @endforeach
                    </select>
                    @error('tingkat_id') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="jurusan_id">Jurusan</label>
                    <select id="jurusan_id" name="jurusan_id" class="input @error('jurusan_id') is-invalid @enderror">
                        <option value="">Pilih jurusan</option>
                        @foreach ($daftarJurusan as $j)
                            <option value="{{ $j->id }}" @selected(old('jurusan_id') == $j->id)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                    @error('jurusan_id') <span class="error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="field" style="max-width:240px">
                <label for="nomor">Nama Kelas</label>
                <input id="nomor" name="nomor" type="number" min="1" max="99"
                       class="input @error('nomor') is-invalid @enderror"
                       value="{{ old('nomor') }}" placeholder="cth. 1" required>
                <span class="hint">Isi angka rombel (1-99). Nama kelas dibuat otomatis, contoh: X Perbankan 1.</span>
                @error('nomor') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field" style="max-width:420px">
                <label for="image">Gambar Kelas</label>
                <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
                       class="input @error('image') is-invalid @enderror">
                <span class="hint">Opsional. JPG/PNG/WEBP, maks 2 MB.</span>
                @error('image') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="form-actions">
                <a href="{{ route('guru.dashboard') }}" class="btn">Batal</a>
                <button type="submit" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Tambah Kelas</button>
            </div>
        </form>
    </div>
</div>
@endsection

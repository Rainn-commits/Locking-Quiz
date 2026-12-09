@extends('admin.layouts.app')

@php $edit = $mapel->exists; @endphp

@section('title', $edit ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran')
@section('heading', $edit ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran')
@section('subheading', $edit ? 'Mengganti nama juga mengganti mapel di semua kuis yang memakainya.' : 'Mapel baru langsung muncul di pilihan guru saat membuat kuis.')

@section('actions')
    <a href="{{ route('admin.mapel.index') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali</a>
@endsection

@section('content')
<style>
    .banner-pratinjau {
        position: relative; aspect-ratio: 16 / 7; max-width: 420px; border-radius: 14px; overflow: hidden;
        background: linear-gradient(120deg, var(--navy), var(--ungu)); margin-bottom: 10px;
    }
    .banner-pratinjau img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .banner-pratinjau b {
        position: absolute; left: 14px; bottom: 10px; color: #fff; font-size: 17px;
        text-shadow: 0 2px 8px rgba(0,0,0,.45);
    }
</style>

<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="POST" action="{{ $edit ? route('admin.mapel.update', $mapel) : route('admin.mapel.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            @if ($edit) @method('PUT') @endif

            <div class="field">
                <label for="name">Nama Mata Pelajaran</label>
                <input id="name" name="name" class="input @error('name') is-invalid @enderror"
                       value="{{ old('name', $mapel->name) }}" placeholder="cth. Matematika" maxlength="100" required>
                @error('name') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="image">Gambar Banner</label>
                <div class="banner-pratinjau" id="pratinjau">
                    <img src="{{ $mapel->image_url }}" alt="" id="pratinjau-img" @if (! $mapel->image_url) hidden @endif>
                    <b id="pratinjau-nama">{{ old('name', $mapel->name) ?: 'Nama mapel' }}</b>
                </div>
                @if ($edit && $mapel->image_url)
                    <label class="checkbox">
                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Hapus gambar ini
                    </label>
                @endif
                <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp" class="input @error('image') is-invalid @enderror">
                <span class="hint">Tampil sebagai banner mapel di aplikasi siswa. Disarankan gambar mendatar (misalnya 1200×525 px), jpg/png/webp, maksimal 2 MB.</span>
                @error('image') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.mapel.index') }}" class="btn">Batal</a>
                <button type="submit" class="btn btn-primary">{{ $edit ? 'Simpan Perubahan' : 'Tambah Mapel' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const nama = document.getElementById('name');
        const label = document.getElementById('pratinjau-nama');
        const img = document.getElementById('pratinjau-img');
        nama.addEventListener('input', () => label.textContent = nama.value.trim() || 'Nama mapel');
        document.getElementById('image').addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            img.src = URL.createObjectURL(file);
            img.hidden = false;
        });
    })();
</script>
@endpush

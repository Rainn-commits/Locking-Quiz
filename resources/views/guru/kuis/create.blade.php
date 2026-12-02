@extends('guru.layouts.app')

@section('title', 'Buat Kuis')
@section('heading', 'Buat Kuis')
@section('subheading', 'Isi data kuis, lalu impor soalnya dari CSV.')

@section('actions')
    <a href="{{ route('guru.kuis.index') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('guru.kuis.store') }}" novalidate>
            @csrf
            <div class="field">
                <label for="title">Judul Kuis</label>
                <input id="title" name="title" class="input @error('title') is-invalid @enderror"
                       value="{{ old('title') }}" placeholder="Contoh: Ulangan Harian Bab 1" required>
                @error('title') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="subject">Mata Pelajaran</label>
                <input id="subject" name="subject" list="daftar-mapel" class="input @error('subject') is-invalid @enderror"
                       value="{{ old('subject') }}" placeholder="Contoh: Matematika" required>
                <datalist id="daftar-mapel">
                    @foreach ($mapel as $m) <option value="{{ $m }}"> @endforeach
                </datalist>
                @error('subject') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="description">Deskripsi <span class="muted">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" class="input">{{ old('description') }}</textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'check']) Simpan & Lanjut Impor Soal</button>
            </div>
        </form>
    </div>
</div>
@endsection

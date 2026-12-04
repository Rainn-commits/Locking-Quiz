@extends('guru.layouts.app')

@section('title', 'Edit Kuis')
@section('heading', 'Edit Kuis')
@section('subheading', $quiz->title)

@section('actions')
    <a href="{{ route('guru.kuis.show', $quiz) }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali</a>
@endsection

@section('content')
<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="POST" action="{{ route('guru.kuis.update', $quiz) }}" novalidate>
            @csrf
            @method('PUT')
            <div class="field">
                <label for="title">Judul Kuis</label>
                <input id="title" name="title" class="input @error('title') is-invalid @enderror"
                       value="{{ old('title', $quiz->title) }}" required>
                @error('title') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="subject">Mata Pelajaran</label>
                <input id="subject" name="subject" list="daftar-mapel" class="input @error('subject') is-invalid @enderror"
                       value="{{ old('subject', $quiz->subject) }}" required>
                <datalist id="daftar-mapel">
                    @foreach ($mapel as $m) <option value="{{ $m }}"> @endforeach
                </datalist>
                <span class="hint">Pilih dari daftar supaya gambar banner mapel muncul di aplikasi siswa.</span>
                @error('subject') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="description">Deskripsi <span class="muted">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" class="input">{{ old('description', $quiz->description) }}</textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'check']) Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

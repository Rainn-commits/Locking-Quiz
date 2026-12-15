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
                <select id="subject" name="subject" class="input @error('subject') is-invalid @enderror" required>
                    <option value="" disabled @selected(! old('subject', $quiz->subject))>Pilih mata pelajaran</option>
                    @foreach ($mapel as $m)
                        <option value="{{ $m }}" @selected(old('subject', $quiz->subject) === $m)>{{ $m }}</option>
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
                <textarea id="description" name="description" rows="3" class="input">{{ old('description', $quiz->description) }}</textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'check']) Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

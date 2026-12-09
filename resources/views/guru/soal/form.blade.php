@extends('guru.layouts.app')

@php $edit = $soal->exists; @endphp

@section('title', $edit ? 'Edit Soal' : 'Tambah Soal')
@section('heading', $edit ? 'Edit Soal' : 'Tambah Soal')
@section('subheading', $kuis->title . ' · ' . $kuis->subject)

@section('actions')
    <a href="{{ route('guru.kuis.show', $kuis) }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali</a>
@endsection

@section('content')
@if ($kuis->status === 'published')
    <div class="alert alert-info">Kuis ini sudah dipublikasikan. Perubahan pada soal langsung berlaku untuk siswa.</div>
@endif

<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" novalidate
              action="{{ $edit ? route('guru.soal.update', [$kuis, $soal]) : route('guru.soal.store', $kuis) }}">
            @csrf
            @if ($edit) @method('PUT') @endif

            <div class="field">
                <label for="prompt">Teks Soal</label>
                <textarea id="prompt" name="prompt" rows="4" class="input @error('prompt') is-invalid @enderror"
                          placeholder="Tulis pertanyaan di sini…" required>{{ old('prompt', $soal->prompt) }}</textarea>
                @error('prompt') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="image">Gambar Soal (opsional)</label>
                @if ($edit && $soal->image_url)
                    <img src="{{ $soal->image_url }}" alt="Gambar soal saat ini" style="max-width:280px;border-radius:8px">
                    <label class="checkbox">
                        <input type="checkbox" name="remove_image" value="1" {{ old('remove_image') ? 'checked' : '' }}> Hapus gambar ini
                    </label>
                    <span class="hint">Pilih file baru di bawah untuk mengganti gambar.</span>
                @endif
                <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
                       class="input @error('image') is-invalid @enderror">
                <span class="hint">Format jpg, png, atau webp. Maksimal 2 MB.</span>
                @error('image') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field" style="max-width:220px">
                <label for="points">Poin Soal</label>
                <input id="points" name="points" type="number" min="1" max="100" step="1" required
                       class="input @error('points') is-invalid @enderror"
                       value="{{ old('points', $soal->points ?? 1) }}">
                <span class="hint">Soal yang lebih sulit bisa diberi poin lebih besar. Nilai akhir tetap 0–100.</span>
                @error('points') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label>Pilihan Jawaban</label>
                <span class="hint">Setiap pilihan boleh berisi teks, gambar, atau keduanya. Isi minimal dua pilihan (maksimal {{ $max }}) dan tandai satu jawaban yang benar. Pilihan tanpa teks dan tanpa gambar diabaikan.</span>

                @foreach ($opsi as $i => $o)
                    @php $huruf = chr(65 + $i); @endphp
                    <div style="border:1px solid var(--garis);border-radius:12px;padding:12px;margin-top:8px">
                        <div style="display:flex;align-items:center;gap:10px">
                            <b style="width:18px">{{ $huruf }}</b>
                            @if ($o['id'])
                                <input type="hidden" name="options[{{ $i }}][id]" value="{{ $o['id'] }}">
                            @endif
                            <input name="options[{{ $i }}][text]" value="{{ $o['text'] }}" maxlength="255"
                                   class="input @error('options.' . $i . '.text') is-invalid @enderror"
                                   placeholder="Teks pilihan {{ $huruf }}" aria-label="Teks pilihan {{ $huruf }}">
                            <label class="checkbox label-benar" style="white-space:nowrap">
                                <input type="radio" name="correct" value="{{ $i }}" @checked((string) $correct === (string) $i)> 
                                <span>Benar</span>
                            </label>
                        </div>

                        <div style="margin:10px 0 0 28px;display:flex;flex-direction:column;gap:6px">
                            @if ($o['image_url'])
                                <img src="{{ $o['image_url'] }}" alt="Gambar pilihan {{ $huruf }} saat ini" style="max-width:200px;border-radius:8px">
                                <label class="checkbox">
                                    <input type="checkbox" name="options[{{ $i }}][remove_image]" value="1" @checked($o['remove_image'])> Hapus gambar pilihan ini
                                </label>
                            @endif
                            <input type="file" name="options[{{ $i }}][image]" accept=".jpg,.jpeg,.png,.webp"
                                   class="input @error('options.' . $i . '.image') is-invalid @enderror"
                                   aria-label="Gambar pilihan {{ $huruf }}">
                            <span class="hint">{{ $o['image_url'] ? 'Pilih file baru untuk mengganti gambar pilihan ini.' : 'Gambar pilihan (opsional), jpg/png/webp maks. 2 MB.' }}</span>
                            @error('options.' . $i . '.text') <span class="error">{{ $message }}</span> @enderror
                            @error('options.' . $i . '.image') <span class="error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                @endforeach

                @error('options') <span class="error">{{ $message }}</span> @enderror
                @error('correct') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="form-actions">
                <a href="{{ route('guru.kuis.show', $kuis) }}" class="btn">Batal</a>
                <button type="submit" class="btn btn-primary">{{ $edit ? 'Simpan Perubahan' : 'Tambah Soal' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

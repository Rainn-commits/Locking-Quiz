@extends('guru.layouts.app')

@php
    $huruf = ['A', 'B', 'C', 'D'];
    $nomor = $quiz->questions()->where('sort_order', '<', $soal->sort_order)->count() + 1;

    $opsiAwal = old('options', $soal->options->pluck('option_text')->pad(4, '')->take(4)->all());
    $benarAwal = (int) old('correct', $soal->options->search(fn ($o) => $o->is_correct));
@endphp

@section('title', 'Edit Soal ' . $nomor)
@section('heading', 'Edit Soal No. ' . $nomor)
@section('subheading', $quiz->title . ' · ' . $quiz->subject)

@section('actions')
    <a href="{{ route('guru.kuis.import', $quiz) }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kembali</a>
@endsection

@section('content')
<div class="card edit-soal">
    <div class="card-body">
        <form method="POST" action="{{ route('guru.kuis.soal.update', [$quiz, $soal->id]) }}" novalidate>
            @csrf
            @method('PUT')

         <div class="field">
            <label for="explanation">Alasan / Pembahasan <span class="muted">(opsional)</span></label>
            <span class="hint">Ditampilkan ke siswa di halaman pembahasan, setelah jadwal kuis berakhir. Jelaskan kenapa jawaban yang benar itu benar.</span>
            <textarea id="explanation" name="explanation" rows="4" maxlength="2000"
                    class="input @error('explanation') is-invalid @enderror"
                    placeholder="Contoh: Lawan dari kata rajin adalah malas.">{{ old('explanation', $soal->explanation) }}</textarea>
            @error('explanation') <span class="error">{{ $message }}</span> @enderror
        </div>

            <div class="field">
                <label>Pilihan Jawaban</label>
                <span class="hint">Isi minimal 2 pilihan. Klik bulatan di kiri untuk menandai jawaban yang benar.</span>

                <div class="opsi-edit-list">
                    @foreach ($huruf as $i => $h)
                        <label class="opsi-edit {{ $benarAwal === $i ? 'benar' : '' }}">
                            <input type="radio" name="correct" value="{{ $i }}" @checked($benarAwal === $i)>
                            <span class="opsi-huruf">{{ $h }}</span>
                            <input type="text" name="options[{{ $i }}]" class="input"
                                   value="{{ $opsiAwal[$i] ?? '' }}"
                                   placeholder="{{ $i < 2 ? 'Pilihan ' . $h : 'Pilihan ' . $h . ' (opsional)' }}" maxlength="255">
                            <span class="opsi-tanda">@include('admin.partials.icon', ['name' => 'check']) Benar</span>
                        </label>
                    @endforeach
                </div>

                @error('options') <span class="error">{{ $message }}</span> @enderror
                @error('options.*') <span class="error">{{ $message }}</span> @enderror
                @error('correct') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="form-actions">
                <a href="{{ route('guru.kuis.import', $quiz) }}" class="btn">Batal</a>
                <button type="submit" class="btn btn-primary">
                    @include('admin.partials.icon', ['name' => 'check']) Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.opsi-edit input[type=radio]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        document.querySelectorAll('.opsi-edit').forEach(el => el.classList.remove('benar'));
        radio.closest('.opsi-edit').classList.add('benar');
    });
});
</script>
@endpush

@extends('guru.layouts.app')

@php
    $nilaiTgl = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $modeKode = old('mode_kode', $kuis->access_code ? 'otomatis' : 'tanpa');
@endphp

@section('title', 'Pengaturan · ' . $kuis->title)
@section('heading', $kuis->title)
@section('subheading', $kuis->subject . ' · ' . $kuis->questions_count . ' soal')

@section('actions')
    <a href="{{ route('guru.kuis.index') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kuis Saya</a>
@endsection

@section('content')
@include('guru.kuis.partials.tab', ['aktif' => 'pengaturan'])

<style>
    [hidden] { display: none !important; }
    .atur-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; align-items: start; }
    .atur-grid .card-head h2, .card-jadwal .card-head h2 { display: flex; align-items: center; gap: 8px; }
    .atur-grid .card-head svg, .card-jadwal .card-head svg { width: 18px; height: 18px; color: var(--ungu-tua); }
    .pilih-kode { display: grid; gap: 8px; }
    .pilih-kode label {
        display: flex; gap: 10px; align-items: flex-start; cursor: pointer;
        padding: 10px 12px; border: 1px solid var(--garis); border-radius: 12px; font-weight: 500;
    }
    .pilih-kode label:has(input:checked) { border-color: var(--ungu); background: var(--ungu-muda); }
    .pilih-kode small { display: block; color: var(--abu); font-weight: 400; }
    .kode-sekarang {
        display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 12px;
        padding: 12px 14px; border-radius: 12px; background: var(--navy); color: #fff;
    }
    .kode-sekarang b { font-size: 22px; letter-spacing: 4px; font-family: ui-monospace, monospace; }
    .kode-sekarang .btn { background: rgba(255,255,255,.15); color: #fff; }
    .saklar {
        display: flex; justify-content: space-between; align-items: center; gap: 14px;
        padding: 12px 0; border-bottom: 1px dashed var(--garis); cursor: pointer;
    }
    .saklar:last-child { border-bottom: 0; }
    .saklar small { display: block; color: var(--abu); }
    .jadwal-kelas td { vertical-align: middle; }
    .jadwal-kelas td:first-child { white-space: nowrap; }
    .jadwal-kelas .input { min-width: 190px; }
    .badge-abu { background: #eef0f6; color: var(--abu); }
    .saklar input { width: 40px; height: 22px; accent-color: var(--ungu-tua); flex-shrink: 0; }
    @media (max-width: 960px) { .atur-grid { grid-template-columns: 1fr; } }
</style>

<form method="POST" action="{{ route('guru.kuis.pengaturan.update', $kuis) }}" novalidate>
    @csrf
    @method('PUT')

    <div class="atur-grid">
        <div class="card">
            <div class="card-head"><h2>@include('admin.partials.icon', ['name' => 'book']) Jadwal Umum & Penilaian</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="start_at">Mulai</label>
                        <input type="datetime-local" id="start_at" name="start_at" class="input @error('start_at') is-invalid @enderror"
                               value="{{ old('start_at', $nilaiTgl($kuis->start_at)) }}">
                        @error('start_at') <span class="error">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="end_at">Selesai</label>
                        <input type="datetime-local" id="end_at" name="end_at" class="input @error('end_at') is-invalid @enderror"
                               value="{{ old('end_at', $nilaiTgl($kuis->end_at)) }}">
                        @error('end_at') <span class="error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <p class="muted" style="margin:-6px 0 16px;font-size:12px">Berlaku untuk semua kelas, kecuali kelas yang diberi jadwal khusus di bawah. Kosongkan kalau kuis boleh dikerjakan kapan saja selama dipublikasikan.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="duration_minutes">Durasi (menit)</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="600"
                               class="input @error('duration_minutes') is-invalid @enderror"
                               value="{{ old('duration_minutes', $kuis->duration_minutes) }}" placeholder="Tanpa batas">
                        @error('duration_minutes') <span class="error">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="passing_score">Nilai minimal lulus (KKM)</label>
                        <input type="number" id="passing_score" name="passing_score" min="0" max="100" required
                               class="input @error('passing_score') is-invalid @enderror"
                               value="{{ old('passing_score', $kuis->passing_score ?? 70) }}">
                        @error('passing_score') <span class="error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2>@include('admin.partials.icon', ['name' => 'key']) Kode Akses</h2></div>
            <div class="card-body">
                <div class="pilih-kode">
                    <label>
                        <input type="radio" name="mode_kode" value="tanpa" @checked($modeKode === 'tanpa')>
                        <span>Tanpa kode<small>Siswa langsung bisa mulai mengerjakan.</small></span>
                    </label>
                    <label>
                        <input type="radio" name="mode_kode" value="otomatis" @checked($modeKode === 'otomatis')>
                        <span>Buat otomatis<small>Sistem membuat kode 6 karakter, bagikan ke siswa saat ujian dimulai.</small></span>
                    </label>
                    <label>
                        <input type="radio" name="mode_kode" value="manual" @checked($modeKode === 'manual')>
                        <span>Tentukan sendiri<small>4–10 huruf/angka, misalnya UHMTK1.</small></span>
                    </label>
                </div>

                <div class="field" id="isi-kode" style="margin-top:12px" @if ($modeKode !== 'manual') hidden @endif>
                    <input name="kode_akses" class="input @error('kode_akses') is-invalid @enderror" maxlength="10"
                           style="text-transform:uppercase;letter-spacing:2px"
                           value="{{ old('kode_akses', $kuis->access_code) }}" placeholder="Contoh: UHMTK1">
                    @error('kode_akses') <span class="error">{{ $message }}</span> @enderror
                </div>

                @if ($kuis->access_code)
                    <div class="kode-sekarang">
                        <div><small style="opacity:.75">Kode saat ini</small><br><b>{{ $kuis->access_code }}</b></div>
                        <label class="btn btn-sm" title="Buat kode baru saat disimpan">
                            <input type="checkbox" name="ganti_kode" value="1" style="accent-color:#fff"> Ganti kode
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2>@include('admin.partials.icon', ['name' => 'shield']) Keamanan Ujian</h2></div>
            <div class="card-body">
                <div class="field" style="margin-bottom:0">
                    <label for="max_violations">Batas pelanggaran sebelum siswa terkunci</label>
                    <input type="number" id="max_violations" name="max_violations" min="1" max="20" required
                           class="input @error('max_violations') is-invalid @enderror"
                           value="{{ old('max_violations', $kuis->max_violations ?? \App\Models\Quiz::DEFAULT_MAKS_PELANGGARAN) }}">
                    <span class="hint">Pelanggaran misalnya keluar aplikasi, screenshot, atau membuka layar terbagi.</span>
                    @error('max_violations') <span class="error">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2>@include('admin.partials.icon', ['name' => 'layers']) Urutan Soal</h2></div>
            <div class="card-body">
                <label class="saklar">
                    <span><b>Acak urutan soal</b><small>Setiap siswa mendapat urutan soal yang berbeda.</small></span>
                    <input type="checkbox" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $kuis->shuffle_questions))>
                </label>
                <label class="saklar">
                    <span><b>Acak pilihan jawaban</b><small>Urutan A–D diacak untuk setiap siswa.</small></span>
                    <input type="checkbox" name="shuffle_options" value="1" @checked(old('shuffle_options', $kuis->shuffle_options))>
                </label>
            </div>
        </div>
    </div>

    @if ($kuis->kelas->isNotEmpty())
        <div class="card card-jadwal" style="margin-top:18px">
            <div class="card-head">
                <h2>@include('admin.partials.icon', ['name' => 'layers']) Jadwal per Kelas</h2>
                <span class="muted" style="font-size:12px">Opsional</span>
            </div>
            <div class="card-body">
                <p class="muted" style="margin:0 0 14px;font-size:13px">
                    Isi kalau tiap kelas ujian di hari atau jam berbeda dengan soal yang sama.
                    Kelas yang dikosongkan mengikuti <b>Jadwal Umum</b> di atas.
                </p>
                <div class="table-wrap">
                    <table class="jadwal-kelas">
                        <thead>
                            <tr><th>Kelas</th><th>Mulai</th><th>Selesai</th><th style="text-align:center">Berlaku</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($kuis->kelas as $k)
                            @php
                                $mulai = old("jadwal_kelas.{$k->id}.start_at", $nilaiTgl($k->pivot->start_at));
                                $selesai = old("jadwal_kelas.{$k->id}.end_at", $nilaiTgl($k->pivot->end_at));
                                $khusus = $mulai || $selesai;
                            @endphp
                            <tr>
                                <td><b>{{ $k->nama }}</b></td>
                                <td>
                                    <input type="datetime-local" name="jadwal_kelas[{{ $k->id }}][start_at]" value="{{ $mulai }}"
                                           class="input @error("jadwal_kelas.{$k->id}.start_at") is-invalid @enderror" data-jadwal>
                                    @error("jadwal_kelas.{$k->id}.start_at") <span class="error">{{ $message }}</span> @enderror
                                </td>
                                <td>
                                    <input type="datetime-local" name="jadwal_kelas[{{ $k->id }}][end_at]" value="{{ $selesai }}"
                                           class="input @error("jadwal_kelas.{$k->id}.end_at") is-invalid @enderror" data-jadwal>
                                    @error("jadwal_kelas.{$k->id}.end_at") <span class="error">{{ $message }}</span> @enderror
                                </td>
                                <td style="text-align:center">
                                    <span class="badge {{ $khusus ? 'badge-ungu' : 'badge-abu' }}" data-status>{{ $khusus ? 'Jadwal khusus' : 'Ikut jadwal umum' }}</span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="form-actions" style="margin-top:18px">
        <button type="submit" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'check']) Simpan Pengaturan</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.jadwal-kelas tbody tr').forEach(function (baris) {
        var isian = baris.querySelectorAll('[data-jadwal]');
        var status = baris.querySelector('[data-status]');
        isian.forEach(function (el) {
            el.addEventListener('input', function () {
                var khusus = Array.from(isian).some(function (i) { return i.value; });
                status.textContent = khusus ? 'Jadwal khusus' : 'Ikut jadwal umum';
                status.className = 'badge ' + (khusus ? 'badge-ungu' : 'badge-abu');
            });
        });
    });

    function pasangkanJadwal(mulai, selesai) {
        if (!mulai || !selesai) return;
        function perbarui() {
            selesai.min = mulai.value || '';
            var salah = mulai.value && selesai.value && selesai.value <= mulai.value;
            selesai.setCustomValidity(salah ? 'Waktu selesai harus setelah waktu mulai.' : '');
        }
        mulai.addEventListener('input', perbarui);
        mulai.addEventListener('change', perbarui);
        selesai.addEventListener('input', perbarui);
        selesai.addEventListener('change', perbarui);
        perbarui();
    }
    pasangkanJadwal(document.getElementById('start_at'), document.getElementById('end_at'));
    var formPengaturan = document.getElementById('start_at') && document.getElementById('start_at').form;
    if (formPengaturan) {
        formPengaturan.addEventListener('submit', function (e) {
            var salah = Array.from(formPengaturan.querySelectorAll('input[type=datetime-local]')).find(function (el) { return !el.checkValidity(); });
            if (salah) { e.preventDefault(); salah.reportValidity(); salah.focus(); }
        });
    }
    document.querySelectorAll('.jadwal-kelas tbody tr').forEach(function (baris) {
        pasangkanJadwal(baris.querySelector('input[name$="[start_at]"]'), baris.querySelector('input[name$="[end_at]"]'));
    });

    document.querySelectorAll('input[name="mode_kode"]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.getElementById('isi-kode').hidden = r.value !== 'manual' || !r.checked;
        });
    });
</script>
@endpush

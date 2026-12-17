@extends('guru.layouts.app')

@php
    $jam = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m H:i') : '—';
    $paramKelas = array_filter(['kelas_id' => $kelas?->id]);
    $warnaStatus = ['mengerjakan' => 'badge-ungu', 'waktu_habis' => 'badge-kuning', 'selesai' => 'badge-hijau'];
@endphp

@section('title', 'Hasil · ' . $kuis->title)
@section('heading', $kuis->title)
@section('subheading', $kuis->subject . ' · ' . $kuis->questions_count . ' soal · KKM ' . $kuis->passing_score)

@section('actions')
    <a href="{{ route('guru.kuis.index') }}" class="btn">@include('admin.partials.icon', ['name' => 'back']) Kuis Saya</a>
@endsection

@section('content')
@include('guru.kuis.partials.tab', ['aktif' => 'hasil'])

<style>
    [hidden] { display: none !important; }
    .hasil-stat { grid-template-columns: repeat(5, minmax(0, 1fr)); margin-bottom: 18px; }
    .hasil-stat .stat b small { font-size: 13px; color: var(--abu); font-weight: 500; display: inline; }
    .hasil-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 18px; }
    .hasil-filter form { display: flex; gap: 8px; align-items: center; margin: 0; }
    .ekspor { display: flex; gap: 8px; flex-wrap: wrap; }

    .pantau { margin-bottom: 18px; overflow: hidden; }
    .pantau .card-head { gap: 10px; flex-wrap: wrap; }
    .live { display: inline-flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; color: var(--hijau); }
    .live i { width: 9px; height: 9px; border-radius: 50%; background: var(--hijau); animation: denyut 1.6s infinite; }
    .live.jeda { color: var(--abu); } .live.jeda i { background: var(--abu); animation: none; }
    @keyframes denyut { 0% { box-shadow: 0 0 0 0 rgba(34,160,107,.5); } 70% { box-shadow: 0 0 0 8px rgba(34,160,107,0); } 100% { box-shadow: 0 0 0 0 rgba(34,160,107,0); } }
    .pantau-isi { display: grid; grid-template-columns: minmax(0, 2fr) minmax(240px, 1fr); }
    .pantau-isi > div { padding: 16px 20px; }
    .pantau-isi > div + div { border-left: 1px solid var(--garis); background: #fcfcff; }
    .siswa-live { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px; }
    .siswa-live .item { border: 1px solid var(--garis); border-radius: 12px; padding: 10px 12px; background: #fff; }
    .siswa-live .item.bahaya { border-color: #f6c9c5; background: #fff7f6; }
    .siswa-live .nama { font-weight: 600; font-size: 13px; display: flex; justify-content: space-between; gap: 6px; }
    .siswa-live .meta { font-size: 12px; color: var(--abu); margin-top: 2px; }
    .siswa-live .progres { height: 6px; border-radius: 999px; background: var(--ungu-muda); margin-top: 8px; overflow: hidden; }
    .siswa-live .progres span { display: block; height: 100%; background: var(--ungu); border-radius: 999px; transition: width .4s; }
    .log-pelanggaran { list-style: none; margin: 0; padding: 0; font-size: 12.5px; }
    .log-pelanggaran li { padding: 8px 0; border-bottom: 1px dashed var(--garis); }
    .log-pelanggaran li:last-child { border-bottom: 0; }
    .log-pelanggaran time { color: var(--abu); font-variant-numeric: tabular-nums; margin-right: 6px; }
    .kosong-kecil { color: var(--abu); font-size: 13px; padding: 8px 0; }

    .nilai { font-weight: 700; font-size: 15px; }
    .nilai.lulus { color: #17734d; } .nilai.gagal { color: var(--merah); }
    .belum-list { display: flex; flex-wrap: wrap; gap: 6px; padding: 16px 20px; }
    .belum-list > span { padding: 4px 10px; border-radius: 999px; background: var(--latar); border: 1px solid var(--garis); font-size: 12.5px; }
    .bagian { margin-bottom: 18px; }
    .btn-buka { margin-top: 6px; background: var(--hijau-muda); color: #17734d; }
    .btn-buka svg { width: 14px; height: 14px; }
    .siswa-live .btn-buka { width: 100%; justify-content: center; margin-top: 8px; }

    @media (max-width: 1100px) { .hasil-stat { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 860px) {
        .pantau-isi { grid-template-columns: 1fr; }
        .pantau-isi > div + div { border-left: 0; border-top: 1px solid var(--garis); }
    }
    @media (max-width: 560px) { .hasil-stat { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<div class="hasil-filter">
    <form method="GET">
        <select name="kelas_id" class="input" style="width:auto" onchange="this.form.submit()" aria-label="Filter kelas">
            <option value="">Semua kelas</option>
            @foreach ($daftarKelas as $k)
                <option value="{{ $k->id }}" @selected($kelas?->id === $k->id)>{{ $k->nama }}</option>
            @endforeach
            @if ($kelas && ! $daftarKelas->contains('id', $kelas->id))
                <option value="{{ $kelas->id }}" selected>{{ $kelas->nama }}</option>
            @endif
        </select>
        @if ($kelas)
            <a href="{{ route('guru.kuis.hasil', $kuis) }}" class="btn btn-sm">Reset</a>
        @endif
    </form>

    <div class="ekspor">
        <a href="{{ route('guru.kuis.hasil.ekspor', [$kuis, 'xlsx'] + $paramKelas) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'download']) Excel</a>
        <a href="{{ route('guru.kuis.hasil.ekspor', [$kuis, 'csv'] + $paramKelas) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'download']) CSV</a>
        <a href="{{ route('guru.kuis.hasil.ekspor', [$kuis, 'pdf'] + $paramKelas) }}" class="btn btn-sm btn-navy" target="_blank" rel="noopener">@include('admin.partials.icon', ['name' => 'download']) PDF / Cetak</a>
    </div>
</div>

<div class="grid hasil-stat">
    <div class="card stat"><div class="stat-icon ungu">@include('admin.partials.icon', ['name' => 'users'])</div>
        <div><small>Peserta</small><b data-stat="peserta">{{ $ringkasan['peserta'] }}</b></div></div>
    <div class="card stat"><div class="stat-icon koral">@include('admin.partials.icon', ['name' => 'eye'])</div>
        <div><small>Sedang ujian</small><b data-stat="mengerjakan">{{ $ringkasan['mengerjakan'] }}</b></div></div>
    <div class="card stat"><div class="stat-icon hijau">@include('admin.partials.icon', ['name' => 'check'])</div>
        <div><small>Lulus</small><b><span data-stat="lulus">{{ $ringkasan['lulus'] }}</span><small> / <span data-stat="selesai">{{ $ringkasan['selesai'] }}</span> selesai</small></b></div></div>
    <div class="card stat"><div class="stat-icon ungu">@include('admin.partials.icon', ['name' => 'book'])</div>
        <div><small>Rata-rata nilai</small><b data-stat="rata_rata">{{ $ringkasan['rata_rata'] ?? '—' }}</b></div></div>
    <div class="card stat"><div class="stat-icon merah">@include('admin.partials.icon', ['name' => 'shield'])</div>
        <div><small>Pelanggaran</small><b data-stat="pelanggaran">{{ $ringkasan['pelanggaran'] }}</b></div></div>
</div>

<div class="card pantau">
    <div class="card-head">
        <h2>Pantau Ujian</h2>
        <div style="display:flex;gap:8px;align-items:center">
            <button type="button" class="btn btn-sm" id="btn-suara" aria-pressed="true">Suara: aktif</button>
            <span class="live" id="live"><i></i> <span id="live-teks">Diperbarui otomatis tiap 10 detik</span></span>
        </div>
    </div>
    <div class="pantau-isi">
        <div>
            <div id="daftar-live" class="siswa-live"></div>
            <div id="live-kosong" class="kosong-kecil">Belum ada siswa yang sedang mengerjakan.</div>
        </div>
        <div>
            <b style="font-size:13px">Pelanggaran terbaru</b>
            <ul id="log-live" class="log-pelanggaran"></ul>
            <div id="log-kosong" class="kosong-kecil">Belum ada pelanggaran.</div>
        </div>
    </div>
</div>

<div class="card bagian">
    <div class="card-head">
        <h2>Rekap Nilai</h2>
        @if ($ringkasan['selesai'])
            <span class="muted" style="font-size:13px">Tertinggi {{ $ringkasan['tertinggi'] }} · Terendah {{ $ringkasan['terendah'] }}</span>
        @endif
    </div>
    @if ($peserta->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'inbox'])
            {{ $kelas ? 'Belum ada siswa kelas ' . $kelas->nama . ' yang mengerjakan kuis ini.' : 'Belum ada siswa yang mengerjakan kuis ini.' }}
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>#</th><th>Siswa</th><th>Kelas</th><th>Status</th><th>Mulai</th><th>Selesai</th><th>Benar</th><th>Nilai</th><th>Pelanggaran</th></tr>
                </thead>
                <tbody>
                @foreach ($peserta as $i => $p)
                    <tr>
                        <td class="muted">{{ $i + 1 }}</td>
                        <td>
                            <b>{{ $p->nama }}</b>
                            <span class="sub">{{ $p->nis ? 'NIS ' . $p->nis : $p->email }}@if ($p->percobaan > 1) · {{ $p->percobaan }}× mencoba @endif</span>
                        </td>
                        <td>{{ $p->kelas ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $warnaStatus[$p->status] }}">{{ $status[$p->status] }}</span>
                            @if ($p->terkunci)
                                <span class="badge badge-merah">Terkunci</span>
                                <form method="POST" action="{{ route('guru.kuis.hasil.buka-kunci', [$kuis, $p->user_id]) }}" class="inline"
                                      data-konfirmasi="Buka kunci {{ $p->nama }}? Siswa bisa melanjutkan ujiannya.">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-buka">@include('admin.partials.icon', ['name' => 'unlock']) Buka kunci</button>
                                </form>
                            @endif
                        </td>
                        <td>{{ $jam($p->mulai) }}</td>
                        <td>{{ $jam($p->selesai) }}</td>
                        <td>{{ $p->status === 'selesai' ? $p->benar . '/' . $p->total_soal : $p->dijawab . '/' . $p->total_soal . ' dijawab' }}</td>
                        <td>
                            @if ($p->status === 'selesai')
                                <span class="nilai {{ $p->lulus ? 'lulus' : 'gagal' }}">{{ $p->nilai }}</span>
                                <span class="sub">{{ $p->lulus ? 'Lulus' : 'Belum lulus' }}</span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($p->pelanggaran)
                                <span class="badge badge-merah">{{ $p->pelanggaran }}×</span>
                            @else
                                <span class="muted">0</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@if ($kelas)
    <div class="card bagian">
        <div class="card-head">
            <h2>Belum Mengerjakan · {{ $kelas->nama }}</h2>
            <span class="badge badge-kuning">{{ $belum->count() }} siswa</span>
        </div>
        @if ($belum->isEmpty())
            <div class="kosong-kecil" style="padding:16px 20px">Semua siswa di kelas ini sudah membuka kuis.</div>
        @else
            <div class="belum-list">
                @foreach ($belum as $b)
                    <span>{{ $b->nama }}@if ($b->nis) <span class="muted">· {{ $b->nis }}</span>@endif</span>
                @endforeach
            </div>
        @endif
    </div>
@endif

<div class="card">
    <div class="card-head">
        <h2>Riwayat Pelanggaran</h2>
        <span class="badge badge-merah">{{ $pelanggaran->count() }}</span>
    </div>
    @if ($pelanggaran->isEmpty())
        <div class="empty">
            @include('admin.partials.icon', ['name' => 'shield'])
            Tidak ada pelanggaran tercatat.
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Waktu</th><th>Siswa</th><th>Kelas</th><th>Jenis</th><th>Keterangan</th></tr></thead>
                <tbody>
                @foreach ($pelanggaran as $v)
                    <tr>
                        <td class="muted" style="white-space:nowrap">{{ $v->waktu?->format('d/m H:i:s') }}</td>
                        <td><b>{{ $v->nama }}</b>@if ($v->nis)<span class="sub">NIS {{ $v->nis }}</span>@endif</td>
                        <td>{{ $v->kelas ?? '—' }}</td>
                        <td><span class="badge badge-merah">{{ $v->jenis }}</span></td>
                        <td class="muted">{{ $v->detail ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($pelanggaran->count() >= 200)
            <p class="muted" style="padding:10px 20px;font-size:12px">Menampilkan 200 pelanggaran terbaru.</p>
        @endif
    @endif
</div>
@endsection

@push('scripts')
{{-- Nilai dari server untuk script di bawah, dibaca lewat atribut data supaya script bebas sintaks Blade --}}
<div id="data-pantau" hidden
     data-url="{{ route('guru.kuis.hasil.pantau', [$kuis] + $paramKelas) }}"
     data-kunci-suara="pantau-suara-{{ $kuis->id }}"
     data-suara-peringatan="{{ asset('sounds/peringatan.mp3') }}"
     data-suara-terkunci="{{ asset('sounds/terkunci.mp3') }}"
     data-csrf="{{ csrf_token() }}"></div>
<script>
(function () {
    const dataPantau = document.getElementById('data-pantau').dataset;
    const url = dataPantau.url;
    const daftar = document.getElementById('daftar-live');
    const kosong = document.getElementById('live-kosong');
    const log = document.getElementById('log-live');
    const logKosong = document.getElementById('log-kosong');
    const live = document.getElementById('live');
    const liveTeks = document.getElementById('live-teks');
    let timer = null;

    const keySuara = dataPantau.kunciSuara;
    let suaraAktif = localStorage.getItem(keySuara) !== 'mati';
    const btnSuara = document.getElementById('btn-suara');
    const audioPeringatan = new Audio(dataPantau.suaraPeringatan);
    const audioTerkunci = new Audio(dataPantau.suaraTerkunci);
    audioPeringatan.preload = 'auto';
    audioTerkunci.preload = 'auto';
    let sudahInteraksi = false;
    let inisialisasiPantau = true;
    const seenViolationIds = new Set();
    const seenLocked = new Set();

    function setSuara(aktif) {
        suaraAktif = aktif;
        localStorage.setItem(keySuara, aktif ? 'aktif' : 'mati');
        btnSuara.textContent = aktif ? 'Suara: aktif' : 'Suara: mati';
        btnSuara.setAttribute('aria-pressed', String(aktif));
    }
    setSuara(suaraAktif);
    btnSuara.addEventListener('click', () => {
        sudahInteraksi = true;
        setSuara(!suaraAktif);
    });
    ['click', 'keydown', 'touchstart'].forEach(ev =>
        document.addEventListener(ev, () => { sudahInteraksi = true; }, { once: true, capture: true })
    );
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const sisa = d => d === null ? 'tanpa batas' : (Math.floor(d / 60) + ':' + String(d % 60).padStart(2, '0') + ' lagi');

    function render(data) {
        const violationIds = (data.pelanggaran_terbaru || []).map(v => v.id).filter(Boolean);
        const lockedIds = (data.mengerjakan || []).filter(s => s.terkunci).map(s => s.user_id).filter(Boolean);
        const adaPelanggaranBaru = violationIds.some(id => !seenViolationIds.has(id));
        const adaTerkunciBaru = lockedIds.some(id => !seenLocked.has(id));
        violationIds.forEach(id => seenViolationIds.add(id));
        [...seenLocked].forEach(id => { if (!lockedIds.includes(id)) seenLocked.delete(id); });
        lockedIds.forEach(id => seenLocked.add(id));

        if (!inisialisasiPantau && suaraAktif && sudahInteraksi) {
            if (adaTerkunciBaru) {
                audioTerkunci.currentTime = 0;
                audioTerkunci.play().catch(() => {});
            } else if (adaPelanggaranBaru) {
                audioPeringatan.currentTime = 0;
                audioPeringatan.play().catch(() => {});
            }
        }
        inisialisasiPantau = false;
        Object.entries(data.ringkasan).forEach(([k, v]) => {
            document.querySelectorAll('[data-stat="' + k + '"]').forEach(el => el.textContent = v ?? '—');
        });

        daftar.innerHTML = data.mengerjakan.map(s => {
            const persen = s.total_soal ? Math.round(s.dijawab / s.total_soal * 100) : 0;
            return `<div class="item ${s.pelanggaran || s.terkunci ? 'bahaya' : ''}">
                <div class="nama"><span>${esc(s.nama)}</span>${s.terkunci ? '<span class="badge badge-merah">Terkunci</span>' : (s.pelanggaran ? '<span class="badge badge-merah">' + s.pelanggaran + '×</span>' : '')}</div>
                <div class="meta">${esc(s.kelas || '—')} · mulai ${esc(s.mulai)} · ${sisa(s.sisa_detik)}</div>
                <div class="progres"><span style="width:${persen}%"></span></div>
                <div class="meta">${s.dijawab}/${s.total_soal} soal dijawab</div>
                ${s.buka_kunci_url ? `<button type="button" class="btn btn-sm btn-buka" data-buka="${esc(s.buka_kunci_url)}" data-nama="${esc(s.nama)}">Buka kunci</button>` : ''}
            </div>`;
        }).join('');
        kosong.hidden = data.mengerjakan.length > 0;

        log.innerHTML = data.pelanggaran_terbaru.map(v =>
            `<li><time>${esc(v.waktu)}</time><b>${esc(v.nama)}</b> <span class="muted">${esc(v.kelas || '')}</span><br>${esc(v.jenis)}</li>`
        ).join('');
        logKosong.hidden = data.pelanggaran_terbaru.length > 0;

        live.classList.remove('jeda');
        liveTeks.textContent = 'Langsung · diperbarui ' + data.waktu;
    }

    async function ambil() {
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error(res.status);
            render(await res.json());
        } catch (e) {
            live.classList.add('jeda');
            liveTeks.textContent = 'Gagal memperbarui, mencoba lagi…';
        }
    }

    function mulai() { ambil(); clearInterval(timer); timer = setInterval(ambil, 10000); }

    daftar.addEventListener('click', async function (e) {
        const btn = e.target.closest('[data-buka]');
        if (!btn || !(await window.konfirmasi('Buka kunci ' + btn.dataset.nama + '? Siswa bisa melanjutkan ujiannya.'))) return;
        btn.disabled = true; btn.textContent = 'Membuka…';
        try {
            const res = await fetch(btn.dataset.buka, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': dataPantau.csrf },
            });
            if (!res.ok) throw new Error(res.status);
            ambil();
        } catch (err) {
            btn.disabled = false; btn.textContent = 'Gagal, coba lagi';
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) { clearInterval(timer); live.classList.add('jeda'); liveTeks.textContent = 'Dijeda'; }
        else mulai();
    });
    mulai();
})();
</script>
@endpush

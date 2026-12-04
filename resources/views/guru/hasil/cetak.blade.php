<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Nilai · {{ $kuis->title }}{{ $kelas ? ' · ' . $kelas->nama : '' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Poppins", "Segoe UI", Arial, sans-serif; color: #1f2547; font-size: 12px; margin: 0; padding: 24px; background: #f6f7fc; }
        .kertas { background: #fff; max-width: 1100px; margin: 0 auto; padding: 28px 32px; border-radius: 14px; box-shadow: 0 4px 16px rgba(31,37,71,.08); }
        .kop { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 14px; border-bottom: 3px solid #7b7fe0; }
        .kop h1 { margin: 0; font-size: 20px; }
        .kop p { margin: 4px 0 0; color: #6b7193; }
        .kop .merek { text-align: right; font-weight: 700; color: #5d61c9; }
        .kop .merek small { display: block; font-weight: 400; color: #6b7193; }
        .info { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 16px 0; }
        .info div { background: #f6f7fc; border-radius: 10px; padding: 10px 12px; }
        .info small { display: block; color: #6b7193; }
        .info b { font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1f2547; color: #fff; text-align: left; font-weight: 600; }
        th, td { padding: 7px 8px; border-bottom: 1px solid #e4e6f2; }
        tbody tr:nth-child(even) td { background: #fafbff; }
        .angka { text-align: center; }
        .lulus { color: #17734d; font-weight: 700; } .gagal { color: #e0473e; font-weight: 700; }
        .ttd { display: flex; justify-content: flex-end; margin-top: 36px; }
        .ttd div { text-align: center; min-width: 220px; }
        .ttd .garis { margin-top: 64px; border-top: 1px solid #1f2547; padding-top: 4px; font-weight: 600; }
        .alat { max-width: 1100px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .alat button { border: 0; border-radius: 10px; padding: 9px 16px; font: inherit; font-weight: 600; cursor: pointer; background: #7b7fe0; color: #fff; }
        .alat button.kedua { background: #fff; color: #1f2547; border: 1px solid #e4e6f2; }
        @media print {
            body { background: #fff; padding: 0; }
            .kertas { box-shadow: none; padding: 0; max-width: none; }
            .alat { display: none; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="alat">
        <button type="button" class="kedua" onclick="window.close()">Tutup</button>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="kertas">
        <div class="kop">
            <div>
                <h1>Rekap Nilai: {{ $kuis->title }}</h1>
                <p>{{ $kuis->subject }}{{ $kelas ? ' · Kelas ' . $kelas->nama : ' · Semua kelas' }} · Guru: {{ $guru->name }}</p>
            </div>
            <div class="merek">LOCKING QUIZ<small>Dicetak {{ now()->locale('id')->translatedFormat('j F Y, H:i') }}</small></div>
        </div>

        <div class="info">
            <div><small>Peserta</small><b>{{ $ringkasan['peserta'] }}</b></div>
            <div><small>Lulus (KKM {{ $kuis->passing_score }})</small><b>{{ $ringkasan['lulus'] }} / {{ $ringkasan['selesai'] }}</b></div>
            <div><small>Rata-rata</small><b>{{ $ringkasan['rata_rata'] ?? '—' }}</b></div>
            <div><small>Tertinggi · Terendah</small><b>{{ $ringkasan['tertinggi'] ?? '—' }} · {{ $ringkasan['terendah'] ?? '—' }}</b></div>
        </div>

        <table>
            <thead>
            <tr><th class="angka">No</th><th>Nama</th><th>NIS</th><th>Kelas</th><th>Status</th><th class="angka">Benar</th><th class="angka">Nilai</th><th>Keterangan</th><th class="angka">Pelanggaran</th></tr>
            </thead>
            <tbody>
            @forelse ($peserta as $i => $p)
                <tr>
                    <td class="angka">{{ $i + 1 }}</td>
                    <td>{{ $p->nama }}</td>
                    <td>{{ $p->nis ?? '—' }}</td>
                    <td>{{ $p->kelas ?? '—' }}</td>
                    <td>{{ $status[$p->status] }}</td>
                    <td class="angka">{{ $p->status === 'selesai' ? $p->benar . '/' . $p->total_soal : '—' }}</td>
                    <td class="angka {{ $p->status === 'selesai' ? ($p->lulus ? 'lulus' : 'gagal') : '' }}">{{ $p->nilai ?? '—' }}</td>
                    <td>{{ $p->status !== 'selesai' ? '—' : ($p->lulus ? 'Lulus' : 'Belum lulus') }}</td>
                    <td class="angka">{{ $p->pelanggaran }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;padding:24px;color:#6b7193">Belum ada siswa yang mengerjakan.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="ttd">
            <div>
                Guru Mata Pelajaran
                <div class="garis">{{ $guru->name }}</div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 400));
    </script>
</body>
</html>

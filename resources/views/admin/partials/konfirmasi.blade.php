{{-- Modal konfirmasi bertema panel; menggantikan confirm() bawaan browser ("127.0.0.1:8000 says").
     Pakai di form:  data-konfirmasi="Pesan..."  [data-konfirmasi-judul] [data-konfirmasi-tombol] [data-konfirmasi-tipe="bahaya|peringatan|sukses|info"]
     Pakai di JS:    const ya = await window.konfirmasi('Pesan...', { tipe: 'bahaya' }); --}}
<style>
.kf-overlay {
    position: fixed; inset: 0; z-index: 200; display: grid; place-items: center; padding: 20px;
    background: rgba(31, 37, 71, .35); backdrop-filter: blur(4px);
    opacity: 0; pointer-events: none; transition: opacity .18s ease;
}
.kf-overlay[hidden] { display: none; }
.kf-overlay.buka { opacity: 1; pointer-events: auto; }
.kf-modal {
    width: 100%; max-width: 396px; background: #fff; border-radius: 28px; padding: 32px 30px 28px;
    box-shadow: 0 20px 50px rgba(31, 37, 71, .22); text-align: center;
    transform: translateY(10px) scale(.97); transition: transform .18s ease;
}
.kf-overlay.buka .kf-modal { transform: none; }
.kf-ikon { width: 54px; height: 54px; border-radius: 50%; margin: 0 auto 16px; display: grid; place-items: center; }
.kf-ikon svg { width: 26px; height: 26px; }
.kf-modal h3 { font-family: "Poppins", ui-sans-serif, system-ui, sans-serif; font-size: 20px; font-weight: 700; color: var(--teks); }
.kf-modal p { margin: 10px 0 0; color: #4b5170; font-size: 14.5px; line-height: 1.55; word-break: break-word; }
.kf-aksi { display: flex; gap: 12px; margin-top: 26px; }
.kf-aksi .btn { flex: 1; padding: 13px 16px; border-radius: 999px; font-size: 14.5px; font-weight: 700; }
.kf-batal { background: #eef0f8; color: var(--teks); }
.kf-batal:hover { background: #e4e7f3; filter: none; }
.kf-tipe-bahaya .kf-ikon { background: #fde8e6; color: #e0473e; }
.kf-tipe-bahaya .kf-ya { background: #dc2626; color: #fff; box-shadow: 0 6px 16px rgba(220, 38, 38, .35); }
.kf-tipe-peringatan .kf-ikon { background: var(--kuning-muda); color: #a46b00; }
.kf-tipe-peringatan .kf-ya { background: var(--koral); color: #fff; box-shadow: 0 6px 16px rgba(244, 132, 111, .4); }
.kf-tipe-sukses .kf-ikon { background: var(--hijau-muda); color: var(--hijau); }
.kf-tipe-sukses .kf-ya { background: var(--hijau); color: #fff; box-shadow: 0 6px 16px rgba(34, 160, 107, .35); }
.kf-tipe-info .kf-ikon { background: var(--ungu-muda); color: var(--ungu-tua); }
.kf-tipe-info .kf-ya { background: var(--ungu); color: #fff; box-shadow: 0 6px 16px rgba(123, 127, 224, .4); }
.kf-ya:hover { filter: brightness(.94); }
.kf-ya:focus-visible, .kf-batal:focus-visible { outline: 3px solid rgba(123, 127, 224, .4); outline-offset: 2px; }
@media (prefers-reduced-motion: reduce) { .kf-overlay, .kf-modal { transition: none; } }
</style>

<div class="kf-overlay kf-tipe-info" id="kf-overlay" role="dialog" aria-modal="true" aria-labelledby="kf-judul" aria-describedby="kf-pesan" hidden>
    <div class="kf-modal">
        <div class="kf-ikon" id="kf-ikon"></div>
        <h3 id="kf-judul">Konfirmasi</h3>
        <p id="kf-pesan"></p>
        <div class="kf-aksi">
            <button type="button" class="btn kf-batal" id="kf-batal">Batal</button>
            <button type="button" class="btn kf-ya" id="kf-ya">Ya, lanjutkan</button>
        </div>
    </div>
</div>

<script>
(function () {
    var overlay = document.getElementById('kf-overlay');
    var elJudul = document.getElementById('kf-judul');
    var elPesan = document.getElementById('kf-pesan');
    var elIkon  = document.getElementById('kf-ikon');
    var btnYa   = document.getElementById('kf-ya');
    var btnBatal = document.getElementById('kf-batal');
    var selesai = null, pemicu = null;

    var IKON = {
        bahaya: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5l9.5 16.5h-19L12 3.5z"/><path d="M12 10v4.5M12 17.5h.01"/></svg>',
        peringatan: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2L12 3zM12 10v5M12 18h.01"/></svg>',
        sukses: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/></svg>',
        info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>'
    };

    function tebak(pesan) {
        if (/^hapus/i.test(pesan)) return { tipe: 'bahaya', judul: 'Konfirmasi', tombol: 'Ya, Hapus' };
        if (/^(unlock|buka kunci)/i.test(pesan)) return { tipe: 'sukses', judul: 'Buka kunci?', tombol: 'Ya, buka kunci' };
        if (/^publikasikan/i.test(pesan)) return { tipe: 'sukses', judul: 'Publikasikan kuis?', tombol: 'Ya, publikasikan' };
        if (/^tutup/i.test(pesan)) return { tipe: 'peringatan', judul: 'Tutup kuis?', tombol: 'Ya, tutup' };
        if (/^reset/i.test(pesan)) return { tipe: 'peringatan', judul: 'Reset password?', tombol: 'Ya, reset' };
        return { tipe: 'info', judul: 'Konfirmasi', tombol: 'Ya, lanjutkan' };
    }

    function tutup(hasil) {
        overlay.classList.remove('buka');
        setTimeout(function () { overlay.hidden = true; }, 180);
        document.body.style.overflow = '';
        var cb = selesai; selesai = null;
        if (pemicu && pemicu.focus) pemicu.focus();
        if (cb) cb(hasil);
    }

    window.konfirmasi = function (pesan, opsi) {
        opsi = opsi || {};
        var t = tebak(pesan);
        var tipe = opsi.tipe || t.tipe;
        pemicu = document.activeElement;
        overlay.className = 'kf-overlay kf-tipe-' + tipe;
        elIkon.innerHTML = IKON[tipe] || IKON.info;
        elJudul.textContent = opsi.judul || t.judul;
        elPesan.textContent = pesan;
        btnYa.textContent = opsi.tombol || t.tombol;
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(function () { overlay.classList.add('buka'); btnYa.focus(); });
        return new Promise(function (resolve) { selesai = resolve; });
    };

    btnYa.addEventListener('click', function () { tutup(true); });
    btnBatal.addEventListener('click', function () { tutup(false); });
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) tutup(false); });
    document.addEventListener('keydown', function (e) {
        if (overlay.hidden || !selesai) return;
        if (e.key === 'Escape') tutup(false);
        if (e.key === 'Tab') { // fokus tetap di dalam modal
            e.preventDefault();
            (document.activeElement === btnYa ? btnBatal : btnYa).focus();
        }
    });

    // Form dengan data-konfirmasi: tahan submit sampai pengguna setuju
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.hasAttribute || !form.hasAttribute('data-konfirmasi') || form.dataset.kfOk) return;
        e.preventDefault();
        var tombol = e.submitter || null;
        window.konfirmasi(form.dataset.konfirmasi, {
            judul: form.dataset.konfirmasiJudul, tombol: form.dataset.konfirmasiTombol, tipe: form.dataset.konfirmasiTipe
        }).then(function (ya) {
            if (!ya) return;
            form.dataset.kfOk = '1';
            if (form.requestSubmit) form.requestSubmit(tombol); else form.submit();
        });
    }, true);
})();
</script>

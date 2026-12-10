<style>
:root {
    --ungu: #7b7fe0;
    --ungu-tua: #5d61c9;
    --ungu-muda: #eef0ff;
    --koral: #f4846f;
    --koral-tua: #e66a53;
    --navy: #1f2547;
    --navy-2: #2c3463;
    --hijau: #22a06b;
    --hijau-muda: #e3f6ec;
    --merah: #e0473e;
    --merah-muda: #fdecea;
    --kuning-muda: #fff6e0;
    --teks: #1f2547;
    --abu: #6b7193;
    --garis: #e4e6f2;
    --latar: #f6f7fc;
    --putih: #ffffff;
    --radius: 14px;
    --bayang: 0 1px 2px rgba(31, 37, 71, .06), 0 4px 16px rgba(31, 37, 71, .05);
}

* { box-sizing: border-box; }
html, body { margin: 0; }
body {
    font-family: "Poppins", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    font-size: 14px;
    color: var(--teks);
    background: var(--latar);
    line-height: 1.5;
}
a { color: var(--ungu-tua); text-decoration: none; }
a:hover { text-decoration: underline; }
h1, h2, h3 { margin: 0; line-height: 1.25; }

.shell { display: flex; min-height: 100vh; }
.sidebar {
    width: 248px; flex-shrink: 0;
    background: var(--navy);
    color: #cfd3f5;
    display: flex; flex-direction: column;
    position: sticky; top: 0; height: 100vh;
    overflow: hidden; 
}
.brand { display: flex; align-items: center; gap: 10px; padding: 22px 22px 18px; color: #fff; flex-shrink: 0; }
.brand-logo {
    width: 38px; height: 38px; border-radius: 10px; background: var(--ungu);
    display: grid; place-items: center;
}
.brand-logo svg { width: 22px; height: 22px; }
.brand b { display: block; font-size: 16px; letter-spacing: .3px; }
.brand small { color: #9aa0d6; font-size: 11px; }
.nav {
    padding: 8px 12px; display: flex; flex-direction: column; gap: 2px;
    flex: 1; min-height: 0;
    overflow-y: auto; overscroll-behavior: contain; /* hanya menu yang di-scroll, halaman tidak ikut */
    scrollbar-width: thin; scrollbar-color: var(--navy-2) transparent;
}
.nav::-webkit-scrollbar { width: 6px; }
.nav::-webkit-scrollbar-thumb { background: var(--navy-2); border-radius: 999px; }
.nav::-webkit-scrollbar-track { background: transparent; }
.nav-label { font-size: 11px; text-transform: uppercase; letter-spacing: .8px; color: #7d84bd; padding: 14px 12px 6px; }
.nav a {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border-radius: 10px; color: #cfd3f5; font-weight: 500;
}
.nav a svg { width: 18px; height: 18px; flex-shrink: 0; opacity: .85; }
.nav a:hover { background: var(--navy-2); text-decoration: none; color: #fff; }
.nav a.active { background: var(--ungu); color: #fff; }
.nav a .pill { margin-left: auto; background: var(--koral); color: #fff; border-radius: 999px; font-size: 11px; padding: 1px 8px; }
.sidebar-foot { padding: 14px; border-top: 1px solid rgba(255,255,255,.08); background: var(--navy); flex-shrink: 0; }
.user-box { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.avatar {
    width: 34px; height: 34px; border-radius: 50%; background: var(--koral); color: #fff;
    display: grid; place-items: center; font-weight: 600;
}
.user-box b { display: block; color: #fff; font-size: 13px; }
.user-box small { color: #9aa0d6; font-size: 11px; }
/* Kotak nama di bawah sidebar bisa diklik untuk membuka halaman Akun Saya */
.user-link { text-decoration: none !important; padding: 8px; margin: -8px -8px 10px; border-radius: 12px; transition: background .15s ease; }
.user-link:hover, .user-link.active { background: var(--navy-2); }
.user-teks { min-width: 0; flex: 1; }
.user-teks b, .user-teks small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.user-gear { display: inline-flex; width: 18px; height: 18px; color: #9aa0d6; flex-shrink: 0; transition: transform .3s ease, color .15s ease; }
.user-gear svg { width: 100%; height: 100%; }
.user-link:hover .user-gear { color: #fff; transform: rotate(60deg); }

.main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.topbar {
    display: flex; align-items: center; justify-content: space-between; gap: 16px;
    padding: 22px 32px 0;
}
.topbar h1 { font-size: 22px; font-weight: 700; }
.topbar p { margin: 2px 0 0; color: var(--abu); }
.content { padding: 22px 32px 40px; }

.card { background: var(--putih); border: 1px solid var(--garis); border-radius: var(--radius); box-shadow: var(--bayang); }
.card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--garis); }
.card-head h2 { font-size: 15px; font-weight: 600; }
.card-body { padding: 20px; }

.grid { display: grid; gap: 18px; }
.grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }

.stat { padding: 18px 20px; display: flex; gap: 14px; align-items: center; }
.stat-icon { width: 46px; height: 46px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; }
.stat-icon svg { width: 22px; height: 22px; }
.stat-icon.ungu { background: var(--ungu-muda); color: var(--ungu-tua); }
.stat-icon.koral { background: #ffece8; color: var(--koral-tua); }
.stat-icon.hijau { background: var(--hijau-muda); color: var(--hijau); }
.stat-icon.merah { background: var(--merah-muda); color: var(--merah); }
.stat small { color: var(--abu); display: block; }
.stat b { font-size: 24px; font-weight: 700; }

.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    border: 0; border-radius: 10px; padding: 9px 16px;
    font: inherit; font-weight: 600; cursor: pointer; white-space: nowrap;
    background: var(--ungu-muda); color: var(--ungu-tua);
}
.btn:hover { filter: brightness(.97); text-decoration: none; }
.btn svg { width: 16px; height: 16px; }
.btn-primary { background: var(--koral); color: #fff; }
.btn-primary:hover { background: var(--koral-tua); filter: none; }
.btn-navy { background: var(--navy); color: #fff; }
.btn-success { background: var(--hijau); color: #fff; }
.btn-danger { background: var(--merah-muda); color: var(--merah); }
.btn-ghost { background: transparent; color: #cfd3f5; border: 1px solid rgba(255,255,255,.15); width: 100%; }
.btn-ghost:hover { background: var(--navy-2); }
.btn-sm { padding: 6px 11px; font-size: 12.5px; border-radius: 8px; }
.btn-block { width: 100%; }
.actions { display: flex; gap: 6px; justify-content: flex-end; }
.inline { display: inline; margin: 0; }

.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 12px 20px; text-align: left; border-bottom: 1px solid var(--garis); vertical-align: middle; }
th { font-size: 12px; text-transform: uppercase; letter-spacing: .5px; color: var(--abu); font-weight: 600; background: #fafbff; }
tbody tr:hover { background: #fafbff; }
tbody tr:last-child td { border-bottom: 0; }
td .sub { display: block; color: var(--abu); font-size: 12px; }
.text-right { text-align: right; }
.muted { color: var(--abu); }
.empty { padding: 40px 20px; text-align: center; color: var(--abu); }
.empty svg { width: 40px; height: 40px; color: #c4c8e6; display: block; margin: 0 auto 8px; }

.badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
.badge-hijau { background: var(--hijau-muda); color: var(--hijau); }
.badge-merah { background: var(--merah-muda); color: var(--merah); }
.badge-ungu { background: var(--ungu-muda); color: var(--ungu-tua); }
.badge-kuning { background: var(--kuning-muda); color: #a46b00; }

.label-benar span {color: var(--abu); font-weight: 600;}
.label-benar input[type="radio"]:checked { accent-color: #08af4e; }
.label-benar input:checked + span { color: #08af4e;}

.progress { height: 8px; background: var(--ungu-muda); border-radius: 999px; overflow: hidden; min-width: 90px; }
.progress span { display: block; height: 100%; background: var(--koral); border-radius: 999px; }
.progress.full span { background: var(--hijau); }
.progress-row { display: flex; align-items: center; gap: 8px; }
.progress-row small { color: var(--abu); width: 34px; text-align: right; }

.bar-list { display: flex; flex-direction: column; gap: 14px; }
.bar-item .label { display: flex; justify-content: space-between; margin-bottom: 6px; }
.bar-item .progress { height: 10px; }
.bar-item .progress span { background: var(--ungu); }

.toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 14px 20px; border-bottom: 1px solid var(--garis); }
.toolbar .grow { flex: 1; min-width: 200px; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
.field label { font-weight: 600; font-size: 13px; }
.field .hint { color: var(--abu); font-size: 12px; }
.input, select.input {
    width: 100%; padding: 10px 13px; font: inherit; color: var(--teks);
    border: 1px solid var(--garis); border-radius: 10px; background: #fff; outline: none;
}
.input:focus { border-color: var(--ungu); box-shadow: 0 0 0 3px rgba(123,127,224,.18); }
.input.is-invalid { border-color: var(--merah); }
.error { color: var(--merah); font-size: 12px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 18px; }
.form-actions { display: flex; gap: 10px; justify-content: flex-end; padding-top: 6px; }
.checkbox { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--abu); }

.alert { padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-weight: 500; display: flex; gap: 10px; align-items: center; }
.alert-success { background: var(--hijau-muda); color: #17734d; }
.alert-error { background: var(--merah-muda); color: #b3332b; }
.alert-info { background: var(--ungu-muda); color: var(--ungu-tua); }

.pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 20px; border-top: 1px solid var(--garis); color: var(--abu); font-size: 13px; }
.pages { display: flex; gap: 4px; }
.pages a, .pages span { min-width: 32px; height: 32px; padding: 0 8px; display: grid; place-items: center; border-radius: 8px; color: var(--teks); }
.pages a:hover { background: var(--ungu-muda); text-decoration: none; }
.pages .current { background: var(--ungu); color: #fff; font-weight: 600; }
.pages .disabled { color: #c0c3d8; }

.auth-page {
    min-height: 100vh; display: grid; place-items: center; padding: 24px;
    background:
        radial-gradient(circle at 15% 20%, rgba(255,255,255,.18) 0 60px, transparent 61px),
        radial-gradient(circle at 85% 80%, rgba(255,255,255,.12) 0 90px, transparent 91px),
        var(--ungu);
}
.auth-card { width: 100%; max-width: 400px; background: #fff; border-radius: 22px; padding: 34px 30px; box-shadow: 0 20px 50px rgba(31,37,71,.25); }
.auth-logo { width: 64px; height: 64px; border-radius: 18px; background: var(--ungu); display: grid; place-items: center; margin: 0 auto 14px; }
.auth-logo svg { width: 36px; height: 36px; }
.auth-card h1 { text-align: center; font-size: 22px; }
.auth-card p.lead { text-align: center; color: var(--abu); margin: 6px 0 24px; }
.auth-card .input { background: var(--navy); color: #fff; border-color: var(--navy); padding: 12px 14px; }
.auth-card .input::placeholder { color: #8f95c4; }
.auth-card .input:focus { box-shadow: 0 0 0 3px rgba(244,132,111,.35); border-color: var(--koral); }
.auth-card .btn-primary { padding: 12px; font-size: 15px; border-radius: 12px; }
.auth-switch {
    display: flex; align-items: center; gap: 12px;
    margin: 20px 0 14px; color: var(--abu); font-size: 12px;
}
.auth-switch::before, .auth-switch::after { content: ""; flex: 1; height: 1px; background: var(--garis); }
.btn-outline {
    background: #fff; color: var(--ungu-tua); border: 1.5px solid var(--ungu);
    transition: background .15s ease, transform .15s ease, box-shadow .15s ease;
}
.btn-outline:hover {
    background: var(--ungu-muda); filter: none; text-decoration: none;
    transform: translateY(-1px); box-shadow: 0 6px 16px rgba(123,127,224,.28);
}
.btn-outline:active { transform: translateY(0); box-shadow: none; }
.btn-outline:focus-visible { outline: 3px solid rgba(123,127,224,.35); outline-offset: 2px; }
.auth-card .btn-outline { padding: 11px; font-size: 14px; border-radius: 12px; }
.input-password { position: relative; }
.input-password .input { padding-right: 42px; }
.toggle-password { position: absolute; top: 50%; right: 8px; transform: translateY(-50%); border: 0; background: transparent; cursor: pointer; color: #8f95c4; padding: 4px; display: grid; place-items: center; }
.toggle-password:hover { color: #fff; }
.toggle-password svg { width: 18px; height: 18px; }

@media (max-width: 1100px) { .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

.mobile-bar, .menu-close, .sidebar-backdrop { display: none; }
.menu-btn, .menu-close {
    width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0;
    border: 1px solid rgba(255,255,255,.15); background: transparent; color: #fff;
    place-items: center; cursor: pointer;
}
.menu-btn:hover, .menu-close:hover { background: var(--navy-2); }
.menu-btn svg, .menu-close svg { width: 20px; height: 20px; }
.mobile-brand b { display: block; font-size: 14px; letter-spacing: .3px; }
.mobile-brand small { color: #9aa0d6; font-size: 11px; }

@media (max-width: 860px) {
    .shell { display: block; }
    .mobile-bar {
        display: flex; align-items: center; gap: 12px;
        position: sticky; top: 0; z-index: 40;
        background: var(--navy); color: #fff; padding: 10px 16px;
    }
    .menu-btn, .menu-close { display: inline-grid; }
    .menu-close { margin-left: auto; }
    .sidebar {
        position: fixed; top: 0; left: 0; bottom: 0; z-index: 60;
        width: 264px; max-width: 85vw; height: 100vh; height: 100dvh;
        transform: translateX(-100%); transition: transform .25s ease;
    }
    .sidebar-backdrop {
        display: block; position: fixed; inset: 0; z-index: 55;
        background: rgba(15, 18, 40, .45);
        opacity: 0; pointer-events: none; transition: opacity .25s ease;
    }
    body.sidebar-terbuka { overflow: hidden; }
    body.sidebar-terbuka .sidebar { transform: none; box-shadow: 0 10px 40px rgba(0,0,0,.35); }
    body.sidebar-terbuka .sidebar-backdrop { opacity: 1; pointer-events: auto; }
    .grid-2, .form-grid { grid-template-columns: 1fr; }
    .topbar, .content { padding-left: 16px; padding-right: 16px; }
}
@media (max-width: 520px) { .grid-4 { grid-template-columns: 1fr; } }
@media (prefers-reduced-motion: reduce) {
    .sidebar, .sidebar-backdrop { transition: none; }
}
</style>
<script>
    (function () {
        function atur(buka) {
            document.body.classList.toggle('sidebar-terbuka', buka);
            var tombol = document.querySelector('[data-sidebar-buka]');
            if (tombol) tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        }
        document.addEventListener('click', function (e) {
            if (e.target.closest('[data-sidebar-buka]')) {
                atur(true);
            } else if (e.target.closest('[data-sidebar-tutup]') || e.target.closest('.sidebar .nav a')) {
                atur(false);
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') atur(false);
        });
        window.matchMedia('(min-width: 861px)').addEventListener('change', function (m) {
            if (m.matches) atur(false);
        });
    })();
</script>

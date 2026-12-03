<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password · Locking Quiz</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo" style="color:#fff">@include('admin.partials.icon', ['name' => 'lock'])</div>
        <h1>Lupa Password</h1>
        <p class="lead">Reset password lewat kode OTP email</p>

        <div id="alert" style="display:none"></div>

        <div id="step-email">
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" class="input" placeholder="nama@email.com" autocomplete="email" required>
            </div>
            <button type="button" class="btn btn-primary btn-block" id="btn-send" onclick="sendOtp()">Kirim OTP</button>
        </div>

        <div id="step-reset" style="display:none">
            <div class="field">
                <label for="otp">Kode OTP</label>
                <input id="otp" type="text" class="input" inputmode="numeric" maxlength="6" placeholder="6 digit" autocomplete="one-time-code">
                <span class="hint">Cek email. OTP berlaku 10 menit.</span>
            </div>

            <div class="field">
                <label for="password">Password Baru</label>
                <div class="input-password">
                    <input id="password" type="password" class="input" placeholder="Minimal 8 karakter" autocomplete="new-password">
                    <button type="button" class="toggle-password" data-target="password" aria-label="Tampilkan password">
                        <span class="icon-eye">@include('admin.partials.icon', ['name' => 'eye'])</span>
                        <span class="icon-eye-off" style="display:none">@include('admin.partials.icon', ['name' => 'eye-off'])</span>
                    </button>
                </div>
            </div>

            <div class="field">
                <label for="password_confirmation">Konfirmasi Password</label>
                <div class="input-password">
                    <input id="password_confirmation" type="password" class="input" placeholder="Ulangi password baru" autocomplete="new-password">
                    <button type="button" class="toggle-password" data-target="password_confirmation" aria-label="Tampilkan password">
                        <span class="icon-eye">@include('admin.partials.icon', ['name' => 'eye'])</span>
                        <span class="icon-eye-off" style="display:none">@include('admin.partials.icon', ['name' => 'eye-off'])</span>
                    </button>
                </div>
            </div>

            <button type="button" class="btn btn-primary btn-block" id="btn-reset" onclick="resetPassword()">Reset Password</button>
            <button type="button" class="btn btn-block" style="margin-top:10px;background:transparent;color:var(--ungu-tua)" onclick="sendOtp(true)">Kirim Ulang OTP</button>
        </div>

        <p style="text-align:center;margin-top:18px;font-size:13px">
            <a href="{{ route('admin.login') }}">Login Admin</a> · <a href="{{ route('guru.login') }}">Login Guru</a>
        </p>
    </div>
</div>

<script>
const alertBox = document.getElementById('alert');

function showAlert(message, ok = true) {
    alertBox.style.display = 'block';
    alertBox.className = 'alert ' + (ok ? 'alert-success' : 'alert-error');
    alertBox.textContent = message;
}

function clearAlert() {
    alertBox.style.display = 'none';
    alertBox.textContent = '';
}

async function postJson(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(body)
    });

    const data = await response.json().catch(() => ({}));
    return { ok: response.ok, data };
}

function firstError(data, fallback) {
    if (data.message) return data.message;
    if (data.errors) {
        const first = Object.values(data.errors)[0];
        if (Array.isArray(first) && first[0]) return first[0];
    }
    return fallback;
}

async function sendOtp(resend = false) {
    clearAlert();
    const email = document.getElementById('email').value.trim();
    if (!email) return showAlert('Email wajib diisi.', false);

    const btn = document.getElementById('btn-send');
    btn.disabled = true;
    btn.textContent = 'Mengirim...';

    try {
        const url = resend ? '/api/resend-otp' : '/api/forgot-password';
        const { ok, data } = await postJson(url, { email });
        if (!ok) return showAlert(firstError(data, 'Gagal mengirim OTP.'), false);

        showAlert(data.message || 'OTP dikirim. Cek email.', true);
        document.getElementById('step-reset').style.display = 'block';
    } catch (e) {
        showAlert('Tidak bisa menghubungi server.', false);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Kirim OTP';
    }
}

async function resetPassword() {
    clearAlert();
    const body = {
        email: document.getElementById('email').value.trim(),
        otp: document.getElementById('otp').value.trim(),
        password: document.getElementById('password').value,
        password_confirmation: document.getElementById('password_confirmation').value
    };

    if (!body.email || !body.otp || !body.password) {
        return showAlert('Email, OTP, dan password baru wajib diisi.', false);
    }

    const btn = document.getElementById('btn-reset');
    btn.disabled = true;
    btn.textContent = 'Memproses...';

    try {
        const verify = await postJson('/api/verify-otp', { email: body.email, otp: body.otp });
        if (!verify.ok) return showAlert(firstError(verify.data, 'OTP tidak valid.'), false);

        const reset = await postJson('/api/reset-password', body);
        if (!reset.ok) return showAlert(firstError(reset.data, 'Gagal reset password.'), false);

        showAlert(reset.data.message || 'Password berhasil direset. Silakan login.', true);
        document.getElementById('step-reset').style.display = 'none';
        document.getElementById('step-email').style.display = 'none';
    } catch (e) {
        showAlert('Tidak bisa menghubungi server.', false);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Reset Password';
    }
}

document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('.icon-eye').style.display = show ? 'none' : '';
        btn.querySelector('.icon-eye-off').style.display = show ? '' : 'none';
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
});
</script>
</body>
</html>

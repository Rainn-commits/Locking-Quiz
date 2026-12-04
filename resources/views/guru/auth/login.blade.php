<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Guru · Locking Quiz</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    @include('admin.partials.style')
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo" style="color:#fff">@include('admin.partials.icon', ['name' => 'lock'])</div>
        <h1>Halo, Guru!</h1>
        <p class="lead">Masuk untuk mengelola kuis dan soal Anda</p>

        @include('admin.partials.flash')

        <form method="POST" action="{{ route('guru.login.submit') }}" novalidate>
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" class="input @error('email') is-invalid @enderror"
                       value="{{ old('email') }}" placeholder="guru@sekolah.sch.id" autocomplete="email" autofocus required>
                @error('email') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-password">
                    <input id="password" name="password" type="password" class="input @error('password') is-invalid @enderror"
                           placeholder="Masukkan password" autocomplete="current-password" required>
                    <button type="button" class="toggle-password" data-target="password" aria-label="Tampilkan password">
                        <span class="icon-eye">@include('admin.partials.icon', ['name' => 'eye'])</span>
                        <span class="icon-eye-off" style="display:none">@include('admin.partials.icon', ['name' => 'eye-off'])</span>
                    </button>
                </div>
                @error('password') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px">
                <label class="checkbox" style="margin:0">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Ingat saya
                </label>
                <a href="{{ route('password.forgot') }}" style="font-size:13px">Lupa password?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Login</button>

            <div class="auth-switch">atau</div>
            <a href="{{ route('admin.login') }}" class="btn btn-outline btn-block">
                @include('admin.partials.icon', ['name' => 'shield']) Login Admin
            </a>
        </form>
    </div>
</div>
<script>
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

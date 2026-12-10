@extends($panel . '.layouts.app')

@php $saya = auth()->user(); @endphp

@section('title', 'Akun Saya')
@section('heading', 'Akun Saya')
@section('subheading', 'Informasi akun dan ganti password akun Anda sendiri.')

@section('content')
<div class="card" style="max-width:560px;margin-bottom:18px">
    <div class="card-body" style="display:flex;align-items:center;gap:14px">
        <div class="avatar" style="width:48px;height:48px;font-size:18px">{{ mb_strtoupper(mb_substr($saya->name, 0, 1)) }}</div>
        <div>
            <b style="font-size:16px">{{ $saya->name }}</b>
            <div class="muted" style="font-size:13px">{{ $saya->email }} · {{ ucfirst($saya->role) }}</div>
        </div>
    </div>
</div>

<div class="card" style="max-width:560px">
    <div class="card-head"><h2>Ganti Password</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ route($panel . '.akun.password.update') }}" novalidate>
            @csrf
            @method('PUT')

            <div class="field">
                <label for="password_lama">Password lama</label>
                <input id="password_lama" name="password_lama" type="password" autocomplete="current-password" required
                       class="input @error('password_lama') is-invalid @enderror">
                @error('password_lama') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password">Password baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required
                       class="input @error('password') is-invalid @enderror">
                <span class="hint">Minimal 8 karakter, berisi huruf dan angka.</span>
                @error('password') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="input">
            </div>

            <p class="muted" style="font-size:12.5px;margin:0 0 14px">
                Setelah diganti, akun ini otomatis keluar dari perangkat dan aplikasi lain yang masih login.
            </p>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'key']) Simpan Password</button>
            </div>
        </form>
    </div>
</div>
@endsection

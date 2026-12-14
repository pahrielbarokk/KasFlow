<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mode === 'login' ? 'Masuk' : 'Daftar' }} — KasFlow</title>
    @vite(['resources/css/kasir.css'])
    <style>
        body { min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f6f7fb; }
        .auth-card { width: min(420px, 100%); padding: 32px; border: 1px solid #edf0f5; border-radius: 12px; background: #fff; box-shadow: 0 16px 48px #24324a12; }
        .auth-card h1 { margin: 0 0 8px; font-size: 24px; }
        .auth-card p { margin: 0 0 24px; color: #788397; font-size: 13px; }
        .auth-card .form-field { margin-bottom: 16px; }
        .auth-card .button { width: 100%; justify-content: center; margin-top: 8px; }
        .auth-error { margin: -5px 0 15px; color: #c33c3c; font-size: 12px; }
        .auth-success { margin: -5px 0 15px; color: #176b44; background: #eaf8f0; border-radius: 6px; padding: 10px 12px; font-size: 12px; }
        .auth-switch { margin-top: 20px !important; text-align: center; }
        .auth-switch a { color: #3563e9; font-weight: 600; }
    </style>
</head>
<body>
    <main class="auth-card">
        <div class="brand-mark" style="margin-bottom:20px">K</div>
        <h1>{{ $mode === 'login' ? 'Selamat datang kembali' : 'Buat akun KasFlow' }}</h1>
        <p>{{ $mode === 'login' ? 'Masuk untuk mengelola tokomu.' : 'Daftar untuk mulai menggunakan KasFlow.' }}</p>

        {{-- Pesan status dan validasi ditampilkan tanpa mengubah formulir. --}}
        @if (session('status'))
            <div class="auth-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="auth-error">{{ $errors->first() }}</div>
        @endif

        {{-- Formulir memakai endpoint dan bidang yang berbeda sesuai mode login/daftar. --}}
        <form method="POST" action="{{ $mode === 'login' ? url('/login') : url('/register') }}">
            @csrf
            {{-- Data kontak dan konfirmasi hanya diminta saat membuat akun baru. --}}
            @if ($mode === 'register')
                <div class="form-field">
                    <label for="name">Nama</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
                </div>
                <div class="form-field">
                    <label for="phone">Nomor telepon (opsional)</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" autocomplete="tel">
                </div>
                <div class="form-field">
                    <label for="address">Alamat (opsional)</label>
                    <textarea id="address" name="address" maxlength="1000" autocomplete="street-address">{{ old('address') }}</textarea>
                </div>
            @endif
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
            </div>
            <div class="form-field">
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" required autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}">
            </div>
            @if ($mode === 'register')
                <div class="form-field">
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                </div>
            @else
                <label style="display:flex;align-items:center;gap:8px;font-size:12px">
                    <input type="checkbox" name="remember" value="1"> Ingat saya
                </label>
            @endif
            <button class="button button-primary" type="submit">{{ $mode === 'login' ? 'Masuk' : 'Daftar akun' }}</button>
        </form>

        <p class="auth-switch">
            {{ $mode === 'login' ? 'Belum punya akun?' : 'Sudah punya akun?' }}
            <a href="{{ $mode === 'login' ? route('register') : route('login') }}">{{ $mode === 'login' ? 'Daftar' : 'Masuk' }}</a>
        </p>
    </main>
</body>
</html>

@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
<h1 class="text-center font-heading text-2xl font-bold text-black">Buat kata sandi baru</h1>
@php
    // Email disamarkan, mis. ainun•••@gmail.com
    [$namaEmail, $domainEmail] = array_pad(explode('@', $email, 2), 2, '');
    $emailSamaran = mb_substr($namaEmail, 0, min(5, max(1, mb_strlen($namaEmail) - 2))) . '•••@' . $domainEmail;
@endphp
<p class="mb-6 mt-2 text-center text-xs text-gray-500">
    Untuk akun <b class="text-black">{{ $emailSamaran }}</b>. Gunakan kata sandi yang belum pernah dipakai.
</p>

@include('pages.user.partials.alert')

<form action="{{ route('password.update') }}" method="POST" class="space-y-3">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="email" value="{{ $email }}">
    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">🔒</span>
        <input type="password" name="password" id="password" required placeholder="Kata sandi baru" class="input pl-12 pr-12" oninput="cekPassword()">
        <button type="button" onclick="togglePassword('password')" class="absolute right-4 top-1/2 -translate-y-1/2 text-brand">👁</button>
    </div>

    {{-- Indikator kekuatan --}}
    <div class="h-1 w-full rounded bg-line">
        <div id="strength-bar" class="h-1 w-0 rounded bg-success transition-all"></div>
    </div>
    <p id="strength-text" class="text-xs font-semibold text-success"></p>

    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">🔒</span>
        <input type="password" name="password_confirmation" id="password2" required placeholder="Ulangi kata sandi" class="input pl-12 pr-12" oninput="cekPassword()">
        <button type="button" onclick="togglePassword('password2')" class="absolute right-4 top-1/2 -translate-y-1/2 text-brand">👁</button>
    </div>

    <ul class="space-y-1 text-xs text-gray-500">
        <li id="rule-length">○ Minimal 8 karakter</li>
        <li id="rule-mix">○ Mengandung huruf dan angka</li>
        <li id="rule-match">○ Konfirmasi cocok</li>
    </ul>

    <div class="pt-3 text-center">
        <button type="submit" class="btn-primary text-sm">Simpan Kata Sandi</button>
    </div>
</form>

<p class="mt-4 text-center text-xs text-gray-600">
    Ingat kata sandimu? <a href="{{ route('login') }}" class="font-semibold text-brand underline">Login</a>
</p>

@include('pages.user.partials.toggle-password')

<script>
    function cekPassword() {
        const p1 = document.getElementById('password').value;
        const p2 = document.getElementById('password2').value;

        const rules = {
            'rule-length': p1.length >= 8,
            'rule-mix': /[a-zA-Z]/.test(p1) && /\d/.test(p1),
            'rule-match': p1 !== '' && p1 === p2,
        };

        let skor = 0;
        for (const [id, lolos] of Object.entries(rules)) {
            const el = document.getElementById(id);
            el.textContent = (lolos ? '✓ ' : '○ ') + el.textContent.slice(2);
            el.classList.toggle('text-success', lolos);
            if (lolos) skor++;
        }

        const label = ['', 'Lemah', 'Sedang', 'Kuat'];
        document.getElementById('strength-bar').style.width = (skor / 3 * 100) + '%';
        document.getElementById('strength-text').textContent = skor ? 'Kekuatan: ' + label[skor] : '';
    }
</script>
@endsection

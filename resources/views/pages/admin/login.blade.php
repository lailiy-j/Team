{{-- Login admin berdiri sendiri (tidak pakai sidebar) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <x-head title="Login Admin · Abadi Makmur" />
</head>
<body class="font-sans antialiased">
<div class="grid min-h-screen md:grid-cols-2">

    {{-- Kiri: panel navy --}}
    <div class="hidden flex-col justify-between bg-navy p-12 text-white md:flex">
        <div class="flex items-center gap-3">
            <span class="grid h-14 w-14 place-items-center rounded-lg bg-white">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-10 w-10 object-contain">
            </span>
            <div>
                <p class="font-heading font-bold">TEMAN ABADI MAKMUR</p>
                <p class="text-sm text-white/70">Panel Pengelola Toko</p>
            </div>
        </div>

        <div>
            <h1 class="font-heading text-5xl font-bold leading-tight">Kelola pesanan toko<br>dalam satu layar.</h1>
            <p class="mt-4 max-w-md text-white/80">
                Pantau pesanan masuk dari web &amp; chatbot, verifikasi pembayaran QRIS, siapkan cetakan, dan cek Order ID saat pick-up.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 text-sm">
            @foreach (['Pesanan real-time', 'Verifikasi QRIS', 'Antrian cetak'] as $chip)
                <span class="rounded-full bg-white/10 px-4 py-2">{{ $chip }}</span>
            @endforeach
        </div>
    </div>

    {{-- Kanan: form --}}
    <div class="flex items-center justify-center bg-white px-6 py-12">
        {{-- Tombol dinonaktifkan setelah diklik supaya form tidak terkirim dua kali (penyebab error 419) --}}
        <form action="{{ route('admin.login.post') }}" method="POST" class="w-full max-w-md"
              onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Memproses...';">
            @csrf
            <span class="rounded-full bg-cream-dark px-3 py-1 text-xs font-bold tracking-widest text-brand">KHUSUS ADMIN</span>
            <h2 class="heading mb-6 mt-4 text-3xl">Masuk ke dashboard</h2>

            {{-- Pesan dari server (error login / logout berhasil / akses ditolak) --}}
            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @elseif (session('error'))
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @elseif (session('success'))
                <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            <label class="label">Email admin</label>
            <div class="relative mb-5">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">✉️</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="admin@abadimakmur.id" class="input pl-12">
            </div>

            <label class="label">Kata sandi</label>
            <div class="relative mb-4">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">🔒</span>
                <input type="password" name="password" id="pw" required placeholder="password" class="input pl-12 pr-12">
                <button type="button" onclick="pw.type = pw.type === 'password' ? 'text' : 'password'"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-brand">👁</button>
            </div>

            <div class="mb-6 flex items-center justify-between text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1" class="h-4 w-4" @checked(old('remember'))> Ingat saya</label>
                <a href="{{ route('password.request') }}" class="font-semibold text-brand underline">Lupa kata sandi?</a>
            </div>

            <button type="submit" class="btn-primary w-full">Masuk</button>

            <p class="mt-4 text-center text-xs text-gray-500">
                Akses hanya untuk pengelola UMKM Abadi Makmur. Aktivitas login dicatat.
            </p>
        </form>
    </div>
</div>
</body>
</html>

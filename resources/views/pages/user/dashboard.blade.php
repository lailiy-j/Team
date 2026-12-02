@extends('layouts.user')

@section('title', 'Akun Saya · Teman Abadi Makmur')

{{-- $user, $statistik, $terbaru (boleh null), $riwayat dari AccountController@index --}}
@php
    $tahap = [1 => 'Dibayar', 2 => 'Diproses', 3 => 'Siap Diambil', 4 => 'Selesai'];

    $filter = ['Semua', 'Menunggu Verifikasi', 'Diproses', 'Siap Diambil', 'Selesai'];

    $menu = [
        // 'tab' = bagian di halaman ini; tanpa 'tab' = pindah halaman
        ['label' => 'Pesanan Saya',      'href' => '#pesanan',     'tab' => 'pesanan',
         'icon' => '<path d="M6 2h12v20l-3-2-3 2-3-2-3 2z"/><path d="M9 7h6M9 11h6"/>'],
        ['label' => 'Pengajuan Cetak',   'href' => route('cetak'), 'tab' => null,
         'icon' => '<path d="M6 9V2h12v7"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v8H6z"/>'],
        ['label' => 'Pengaturan Akun',   'href' => '#pengaturan',  'tab' => 'pengaturan',
         'icon' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>'],
    ];
@endphp

@section('content')
<div class="mx-auto grid max-w-7xl gap-6 px-6 py-10 lg:grid-cols-[260px_1fr]">

    {{-- ================= SIDEBAR AKUN ================= --}}
    <aside class="space-y-4">
        <div class="card p-6 text-center">
            <span class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-navy font-heading text-2xl font-bold text-white">
                {{ $user['inisial'] }}
            </span>
            <p class="heading mt-3 text-lg">{{ $user['nama'] }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $user['email'] }}</p>
            @if ($user['terverifikasi'])
                <span class="mt-1 inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] font-bold text-success">✓ Email terverifikasi</span>
            @else
                <span class="mt-1 inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-warning">⚠ Belum diverifikasi</span>
            @endif
            <p class="text-xs text-gray-500">{{ $user['hp'] }}</p>
            <a href="#pengaturan" class="mt-4 inline-block rounded-lg border border-line px-4 py-2 text-sm font-semibold text-navy hover:bg-cream">Edit Profil</a>
        </div>

        <nav class="card p-2 text-sm font-medium">
            @foreach ($menu as $m)
                <a href="{{ $m['href'] }}" @if ($m['tab']) data-tab="{{ $m['tab'] }}" @endif
                   class="menu-akun flex items-center gap-3 rounded-lg px-4 py-3 {{ $m['tab'] === 'pesanan' ? 'bg-cream-dark text-brand' : 'text-gray-800 hover:bg-cream' }}">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">{!! $m['icon'] !!}</svg>
                    {{ $m['label'] }}
                </a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-4 py-3 text-brand hover:bg-red-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M10 17l-5-5 5-5M5 12h12M15 4h4v16h-4"/></svg>
                    Keluar
                </button>
            </form>
        </nav>
    </aside>

    {{-- ================= KONTEN: PESANAN SAYA ================= --}}
    <section id="tab-pesanan" class="min-w-0 space-y-6">
        <h1 class="heading text-3xl">Halo, {{ explode(' ', $user['nama'])[0] }}!</h1>

        {{-- Email belum diverifikasi: belum bisa checkout --}}
        @unless ($user['terverifikasi'])
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                <div>
                    <p class="font-semibold text-amber-800">Email belum diverifikasi</p>
                    <p class="text-amber-700">
                        {{ session('error') ?? 'Kami sudah mengirim link verifikasi ke ' . $user['email'] . '. Verifikasi dulu supaya bisa checkout.' }}
                    </p>
                </div>
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-amber-300 bg-white px-4 py-2 font-semibold text-amber-800 hover:bg-amber-100">Kirim ulang link</button>
                </form>
            </div>
        @endunless

        {{-- Statistik --}}
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($statistik as $s)
                <div class="card p-5">
                    <p class="text-sm text-gray-600">{{ $s['label'] }}</p>
                    <p class="mt-1 font-heading text-3xl font-bold {{ $s['warna'] }}">{{ $s['nilai'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Pesanan terbaru (live) --}}
        @if (! $terbaru)
            <div class="rounded-2xl bg-navy p-6 text-white">
                <p class="text-xs font-bold tracking-widest text-white/70">PESANAN TERBARU</p>
                <p class="mt-1 font-heading text-2xl font-bold">Belum ada pesanan</p>
                <p class="mt-2 text-sm text-white/85">Yuk mulai belanja alat tulis atau ajukan cetak dokumen.</p>
                <a href="{{ route('katalog') }}" class="mt-4 inline-block rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-navy hover:bg-cream">Lihat Katalog</a>
            </div>
        @else
        <div class="rounded-2xl bg-navy p-6 text-white">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold tracking-widest text-white/70">PESANAN TERBARU · LIVE</p>
                    <p class="font-heading text-2xl font-bold">{{ $terbaru['order_id'] }}</p>
                </div>
                <a href="{{ $terbaru['url'] }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-navy hover:bg-cream">Lihat Nota</a>
            </div>

            <div class="mt-5 grid grid-cols-4 gap-2">
                @foreach ($tahap as $no => $label)
                    <div>
                        <div class="h-1.5 rounded-full {{ $no <= $terbaru['status'] ? 'bg-white' : 'bg-white/25' }}"></div>
                        <p class="mt-2 text-xs sm:text-sm {{ $no === $terbaru['status'] ? 'font-bold' : 'text-white/70' }}">{{ $label }}</p>
                    </div>
                @endforeach
            </div>

            <p class="mt-4 text-sm text-white/85">{{ $terbaru['pesan'] }}</p>
        </div>
        @endif

        {{-- Riwayat pesanan --}}
        <div class="card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="heading text-xl">Riwayat Pesanan</h2>
                <div class="flex flex-wrap gap-2" id="filter">
                    @foreach ($filter as $f)
                        <button type="button" data-filter="{{ $f }}"
                                class="rounded-full border px-4 py-1.5 text-sm font-medium transition
                                       {{ $loop->first ? 'border-brand bg-brand text-white' : 'border-line hover:border-brand' }}">
                            {{ $f }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="border-b border-line text-left text-xs font-bold tracking-wider text-gray-500">
                            <th class="px-2 py-3">ORDER ID</th>
                            <th class="px-2 py-3">TANGGAL</th>
                            <th class="px-2 py-3">ISI</th>
                            <th class="px-2 py-3">TOTAL</th>
                            <th class="px-2 py-3">STATUS</th>
                            <th class="px-2 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayat as $r)
                            <tr class="baris border-b border-line last:border-0" data-status="{{ $r['status'] }}">
                                <td class="px-2 py-3.5 font-bold text-navy">{{ $r['id'] }}</td>
                                <td class="px-2 py-3.5 text-gray-600">{{ $r['tanggal'] }}</td>
                                <td class="px-2 py-3.5">{{ $r['isi'] }}</td>
                                <td class="px-2 py-3.5 font-semibold">Rp{{ number_format($r['total'], 0, ',', '.') }}</td>
                                <td class="px-2 py-3.5"><x-badge :status="$r['status']" /></td>
                                <td class="px-2 py-3.5 text-right">
                                    <a href="{{ $r['url'] }}" class="font-semibold text-brand underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="kosong" @if (count($riwayat)) style="display: none" @endif>
                            <td colspan="6" class="py-8 text-center text-gray-400">
                                {{ count($riwayat) ? 'Belum ada pesanan dengan status ini.' : 'Belum ada pesanan.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ================= KONTEN: PENGATURAN AKUN ================= --}}
    <section id="tab-pengaturan" class="min-w-0 space-y-6" style="display: none">
        <h1 class="heading text-3xl">Pengaturan Akun</h1>

        {{-- Data profil --}}
        <form class="card p-6" method="POST" action="{{ route('akun.profil') }}">
            @csrf
            @method('PUT')
            <h2 class="heading text-xl">Data profil</h2>
            <p class="mt-1 text-sm text-gray-500">Nomor WhatsApp dipakai toko untuk mengabari saat pesanan siap diambil.</p>

            @if ($errors->profil->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($errors->profil->all() as $e)
                        <p>{{ $e }}</p>
                    @endforeach
                </div>
            @endif

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Nama lengkap</label>
                    <input type="text" name="nama" value="{{ old('nama', $user['nama']) }}" class="input" required>
                </div>
                <div>
                    <label class="label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user['email_asli']) }}" class="input" required>
                </div>
                <div>
                    <label class="label">No. WhatsApp</label>
                    <input type="tel" name="whatsapp" value="{{ old('whatsapp', $user['whatsapp']) }}" placeholder="081234567890" class="input" required>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="btn-primary">Simpan Profil</button>
            </div>
        </form>

        {{-- Ubah kata sandi --}}
        <form class="card p-6" method="POST" action="{{ route('akun.sandi') }}" onsubmit="return cekSandi(this)">
            @csrf
            @method('PUT')
            <h2 class="heading text-xl">Ubah kata sandi</h2>

            @if ($errors->sandi->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($errors->sandi->all() as $e)
                        <p>{{ $e }}</p>
                    @endforeach
                </div>
            @endif

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Kata sandi lama</label>
                    <input type="password" name="sandi_lama" class="input" required>
                </div>
                <div>
                    <label class="label">Kata sandi baru</label>
                    <input type="password" name="sandi_baru" minlength="8" class="input" required>
                    <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter, mengandung huruf dan angka.</p>
                </div>
                <div>
                    <label class="label">Ulangi kata sandi baru</label>
                    <input type="password" name="sandi_konfirmasi" class="input" required>
                </div>
            </div>
            <p class="pesan-error mt-3 hidden text-sm font-semibold text-brand"></p>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="btn-primary">Ubah Kata Sandi</button>
            </div>
        </form>

        {{-- Notifikasi --}}
        <form class="card p-6" method="POST" action="{{ route('akun.notifikasi') }}">
            @csrf
            @method('PUT')
            <h2 class="heading text-xl">Notifikasi</h2>
            <label class="mt-4 flex cursor-pointer items-center justify-between gap-4">
                <span>
                    <span class="block font-semibold">Email saat status pesanan berubah</span>
                    <span class="text-sm text-gray-500">Kami kirim email saat pembayaran diverifikasi atau ditolak, dan saat pesanan siap diambil.</span>
                </span>
                <span class="relative inline-flex shrink-0 items-center">
                    <input type="checkbox" name="notif_wa" value="1" class="peer sr-only" @checked($user['notif_wa']) onchange="this.form.submit()">
                    <span class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-success"></span>
                    <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                </span>
            </label>
        </form>
    </section>
</div>

{{-- Notifikasi kecil --}}
<div id="toast" class="pointer-events-none fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-full bg-navy px-5 py-2.5 text-sm font-medium text-white opacity-0 shadow-lg transition"></div>

<script>
    // Filter riwayat berdasarkan status (tampilan saja)
    document.querySelectorAll('#filter button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#filter button').forEach(b => {
                b.classList.remove('border-brand', 'bg-brand', 'text-white');
                b.classList.add('border-line');
            });
            btn.classList.remove('border-line');
            btn.classList.add('border-brand', 'bg-brand', 'text-white');

            const pilih = btn.dataset.filter;
            let tampil = 0;
            document.querySelectorAll('.baris').forEach(row => {
                const cocok = pilih === 'Semua' || row.dataset.status === pilih;
                row.style.display = cocok ? '' : 'none';
                if (cocok) tampil++;
            });
            document.getElementById('kosong').style.display = tampil ? 'none' : '';
        });
    });

    // ---------- Pindah bagian: Pesanan Saya <-> Pengaturan Akun ----------
    function tampilkanTab() {
        const tab = location.hash === '#pengaturan' ? 'pengaturan' : 'pesanan';
        document.getElementById('tab-pesanan').style.display = tab === 'pesanan' ? '' : 'none';
        document.getElementById('tab-pengaturan').style.display = tab === 'pengaturan' ? '' : 'none';

        document.querySelectorAll('.menu-akun[data-tab]').forEach(link => {
            const aktif = link.dataset.tab === tab;
            link.classList.toggle('bg-cream-dark', aktif);
            link.classList.toggle('text-brand', aktif);
            link.classList.toggle('text-gray-800', !aktif);
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    window.addEventListener('hashchange', tampilkanTab);
    tampilkanTab();

    // ---------- Notifikasi kecil ----------
    function toast(teks) {
        const el = document.getElementById('toast');
        el.textContent = teks;
        el.style.opacity = 1;
        clearTimeout(window.__toast);
        window.__toast = setTimeout(() => el.style.opacity = 0, 1800);
    }

    // Cek cepat di browser sebelum dikirim (server tetap memvalidasi ulang)
    function cekSandi(form) {
        const baru = form.sandi_baru.value;
        const error = form.querySelector('.pesan-error');
        let pesan = '';

        if (!/[a-zA-Z]/.test(baru) || !/\d/.test(baru)) pesan = 'Kata sandi baru harus mengandung huruf dan angka.';
        else if (baru !== form.sandi_konfirmasi.value) pesan = 'Konfirmasi kata sandi tidak cocok.';

        error.textContent = pesan;
        error.classList.toggle('hidden', !pesan);
        return !pesan;
    }

    // Ada error di form pengaturan → buka bagian Pengaturan Akun
    @if ($errors->profil->any() || $errors->sandi->any())
        if (location.hash !== '#pengaturan') location.hash = '#pengaturan';
    @endif

    @if (session('success'))
        toast(@json(session('success')));
    @endif
</script>
@endsection

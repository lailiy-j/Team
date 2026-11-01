@extends('layouts.user')

@section('title', 'Akun Saya · Teman Abadi Makmur')

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $user = [
        'nama'    => 'Ainun Rara',
        'inisial' => 'AR',
        'email'   => 'ainun•••@gmail.com',
        'hp'      => '0812-xxxx-xxxx',
    ];

    $statistik = [
        ['label' => 'Pesanan aktif',  'nilai' => 2,  'warna' => 'text-navy'],
        ['label' => 'Siap diambil',   'nilai' => 1,  'warna' => 'text-success'],
        ['label' => 'Total pesanan',  'nilai' => 14, 'warna' => 'text-navy'],
    ];

    $terbaru = [
        'order_id' => 'AM-241020-0187',
        'status'   => 2, // 1 Dibayar, 2 Diproses, 3 Siap Diambil, 4 Selesai
        'pesan'    => 'Toko sedang menyiapkan 3 produk + 1 pesanan cetak. Kamu akan mendapat notifikasi saat siap diambil.',
    ];
    $tahap = [1 => 'Dibayar', 2 => 'Diproses', 3 => 'Siap Diambil', 4 => 'Selesai'];

    $riwayat = [
        ['id' => 'AM-241020-0187', 'tanggal' => '20 Okt 2026', 'isi' => '3 produk + cetak', 'total' => 80600, 'status' => 'Diproses'],
        ['id' => 'AM-241018-0163', 'tanggal' => '18 Okt 2026', 'isi' => 'Cetak 40 hal',     'total' => 12000, 'status' => 'Siap Diambil'],
        ['id' => 'AM-241017-0151', 'tanggal' => '17 Okt 2026', 'isi' => '2 produk',         'total' => 15500, 'status' => 'Menunggu Verifikasi'],
        ['id' => 'AM-241009-0098', 'tanggal' => '9 Okt 2026',  'isi' => '5 produk',         'total' => 64000, 'status' => 'Selesai'],
        ['id' => 'AM-240930-0044', 'tanggal' => '30 Sep 2026', 'isi' => 'Cetak + jilid',    'total' => 27000, 'status' => 'Selesai'],
    ];

    $filter = ['Semua', 'Diproses', 'Siap Diambil', 'Selesai'];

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
            <a href="{{ route('login') }}" class="flex items-center gap-3 rounded-lg px-4 py-3 text-brand hover:bg-red-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M10 17l-5-5 5-5M5 12h12M15 4h4v16h-4"/></svg>
                Keluar
            </a>
        </nav>
    </aside>

    {{-- ================= KONTEN: PESANAN SAYA ================= --}}
    <section id="tab-pesanan" class="min-w-0 space-y-6">
        <h1 class="heading text-3xl">Halo, {{ explode(' ', $user['nama'])[0] }}!</h1>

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
        <div class="rounded-2xl bg-navy p-6 text-white">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold tracking-widest text-white/70">PESANAN TERBARU · LIVE</p>
                    <p class="font-heading text-2xl font-bold">{{ $terbaru['order_id'] }}</p>
                </div>
                <a href="{{ route('nota') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-navy hover:bg-cream">Lihat Nota</a>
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
                                    <a href="{{ route('nota') }}" class="font-semibold text-brand underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="kosong" style="display: none">
                            <td colspan="6" class="py-8 text-center text-gray-400">Belum ada pesanan dengan status ini.</td>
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
        <form class="card p-6" onsubmit="simpanForm(event, 'Profil berhasil disimpan')">
            <h2 class="heading text-xl">Data profil</h2>
            <p class="mt-1 text-sm text-gray-500">Nomor WhatsApp dipakai toko untuk mengabari saat pesanan siap diambil.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Nama lengkap</label>
                    <input type="text" name="nama" value="{{ $user['nama'] }}" class="input" required>
                </div>
                <div>
                    <label class="label">Email</label>
                    <input type="email" name="email" value="ainunrara@gmail.com" class="input" required>
                </div>
                <div>
                    <label class="label">No. WhatsApp</label>
                    <input type="tel" name="whatsapp" value="081234567890" class="input" required>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="btn-primary">Simpan Profil</button>
            </div>
        </form>

        {{-- Ubah kata sandi --}}
        <form class="card p-6" onsubmit="simpanSandi(event, this)">
            <h2 class="heading text-xl">Ubah kata sandi</h2>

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
        <div class="card p-6">
            <h2 class="heading text-xl">Notifikasi</h2>
            <label class="mt-4 flex cursor-pointer items-center justify-between gap-4">
                <span>
                    <span class="block font-semibold">WhatsApp saat pesanan siap diambil</span>
                    <span class="text-sm text-gray-500">Kami kirim pesan begitu status berubah menjadi Siap Diambil.</span>
                </span>
                <span class="relative inline-flex shrink-0 items-center">
                    <input type="checkbox" name="notif_wa" class="peer sr-only" checked onchange="toast(this.checked ? 'Notifikasi WhatsApp aktif' : 'Notifikasi WhatsApp nonaktif')">
                    <span class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-success"></span>
                    <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                </span>
            </label>
        </div>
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

    // ---------- Simpan form (tampilan saja, nanti dikirim ke BE) ----------
    function toast(teks) {
        const el = document.getElementById('toast');
        el.textContent = teks;
        el.style.opacity = 1;
        clearTimeout(window.__toast);
        window.__toast = setTimeout(() => el.style.opacity = 0, 1800);
    }

    function simpanForm(e, pesan) {
        e.preventDefault();
        toast(pesan);
    }

    function simpanSandi(e, form) {
        e.preventDefault();
        const baru = form.sandi_baru.value;
        const error = form.querySelector('.pesan-error');
        let pesan = '';

        if (!/[a-zA-Z]/.test(baru) || !/\d/.test(baru)) pesan = 'Kata sandi baru harus mengandung huruf dan angka.';
        else if (baru !== form.sandi_konfirmasi.value) pesan = 'Konfirmasi kata sandi tidak cocok.';

        error.textContent = pesan;
        error.classList.toggle('hidden', !pesan);
        if (pesan) return;

        form.reset();
        toast('Kata sandi berhasil diubah');
    }
</script>
@endsection

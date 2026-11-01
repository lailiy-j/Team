@extends('layouts.user')

@section('title', 'Teman Abadi Makmur · Belanja Praktis, Cetak Cepat')
@section('navbar-search', true)

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $langkah = [
        ['judul' => 'Pilih atau tanya AI',    'isi' => 'Cari di Katalog atau minta rekomendasi murah, premium, dan best seller dari chatbot.'],
        ['judul' => 'Checkout & bayar QRIS',  'isi' => 'Periksa keranjang dan form cetak, lalu bayar melalui QRIS / Midtrans.'],
        ['judul' => 'Terima Order ID',        'isi' => 'Setelah pembayaran terverifikasi, nota digital dengan Order ID terbit otomatis.'],
        ['judul' => 'Ambil di toko',          'isi' => 'Tunggu status "Siap Diambil", lalu tunjukkan Order ID kepada kasir.'],
    ];

    $kategori = [
        ['huruf' => 'A', 'nama' => 'Alat Tulis',            'isi' => 'Pulpen, pensil, spidol'],
        ['huruf' => 'B', 'nama' => 'Buku & Kertas',         'isi' => 'Buku tulis, HVS, folio'],
        ['huruf' => 'S', 'nama' => 'Perlengkapan Sekolah',  'isi' => 'Tas, tempat pensil'],
        ['huruf' => 'G', 'nama' => 'Gambar & Seni',         'isi' => 'Pensil warna, krayon'],
        ['huruf' => 'M', 'nama' => 'Map & Arsip',           'isi' => 'Map, ordner, klip'],
        ['huruf' => 'C', 'nama' => 'Layanan Cetak',         'isi' => 'Print, fotokopi, jilid'],
    ];

    $bestSeller = [
        ['nama' => 'Buku Tulis 58 Lembar',      'kategori' => 'Buku & Kertas', 'harga' => 4000,  'info' => 'Terjual 320+', 'gambar' => 'images/produk/buku-tulis-58.jpeg'],
        ['nama' => 'Pulpen Gel 0.5 Hitam',      'kategori' => 'Alat Tulis',    'harga' => 3500,  'info' => 'Terjual 280+', 'gambar' => 'images/produk/pulpen-gel.jpeg'],
        ['nama' => 'Kertas HVS A4 70gsm (1 rim)', 'kategori' => 'Buku & Kertas', 'harga' => 52000, 'info' => 'Terjual 150+', 'gambar' => 'images/produk/hvs-a4.jpeg'],
        ['nama' => 'Pensil Warna Isi 12',       'kategori' => 'Gambar & Seni', 'harga' => 18000, 'info' => 'Terjual 90+', 'gambar' => 'images/produk/pensil-warna-12.jpeg'],
    ];
@endphp

@section('content')

{{-- ================= HERO ================= --}}
<section class="bg-cream-dark">
    <div class="mx-auto grid max-w-7xl items-center gap-10 px-6 py-14 lg:grid-cols-2">
        <div>
            <span class="rounded-full border border-line bg-white px-3 py-1 text-xs font-medium">
                Toko Alat Tulis &amp; Percetakan · Tasikmalaya
            </span>
            <h1 class="mt-5 font-heading text-4xl font-extrabold leading-tight text-navy md:text-5xl">
                Belanja Praktis, <span class="text-brand">Cetak Cepat,</span> Tinggal Pick-Up!
            </h1>
            <p class="mt-4 max-w-lg text-gray-600">
                Pesan alat tulis dan perlengkapan sekolah, kirim file untuk dicetak, bayar pakai QRIS — lalu ambil di toko
                cukup dengan menunjukkan Order ID.
            </p>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('katalog') }}" class="btn-primary text-sm">Lihat Katalog</a>
                <a href="{{ route('cetak') }}" class="btn-outline text-sm">Ajukan Cetak Dokumen</a>
            </div>

            <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-700">
                <li>✓ Bayar via QRIS</li>
                <li>✓ Rekomendasi AI</li>
                <li>✓ Ambil di toko, tanpa ongkir</li>
            </ul>
        </div>

        {{-- Ilustrasi: preview chatbot + kartu Order ID --}}
        <div class="relative mx-auto w-full max-w-sm">
            <div class="overflow-hidden rounded-2xl bg-white shadow-xl">
                <div class="flex items-center gap-2 bg-navy px-4 py-3 text-white">
                    <span class="grid h-7 w-7 place-items-center rounded-full bg-white text-xs">✏️</span>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold">Asisten Abadi Makmur</p>
                        <p class="text-[10px] text-white/70">Online · siap bantu</p>
                    </div>
                </div>
                <div class="space-y-3 p-4 text-xs">
                    <p class="ml-auto w-fit max-w-[75%] rounded-xl bg-brand px-3 py-2 text-white">Pulpen yang murah buat sekolah ada ya?</p>
                    <p class="w-fit max-w-[75%] rounded-xl bg-gray-100 px-3 py-2">Ini 2 pilihan pulpen termurah yang tersedia:</p>
                    <div class="flex justify-between border-t pt-2"><span class="font-semibold">Pulpen Gel 0.5 Hitam</span><span class="font-bold text-brand">Rp3.500</span></div>
                    <div class="flex justify-between border-t pt-2"><span class="font-semibold">Pulpen Ballpoint Biru</span><span class="font-bold text-brand">Rp2.500</span></div>
                </div>
            </div>

            <div class="absolute -bottom-8 -left-6 rounded-lg border-2 border-dashed border-brand bg-white px-4 py-2 shadow-lg">
                <p class="text-[10px] text-gray-500">ORDER ID</p>
                <p class="font-heading font-bold text-navy">AM-241020-0187</p>
            </div>
        </div>
    </div>
</section>

{{-- ================= CARA PESAN ================= --}}
<section class="mx-auto max-w-7xl px-6 py-14">
    <h2 class="heading text-2xl">Cara pesan di Abadi Makmur</h2>
    <p class="mt-1 text-sm text-gray-500">Empat langkah, dari rumah sampai pick-up di toko.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($langkah as $i => $item)
            <div class="card p-5">
                <span class="grid h-7 w-7 place-items-center rounded-md bg-cream-dark text-sm font-bold text-brand">{{ $i + 1 }}</span>
                <h3 class="mt-3 font-semibold text-navy">{{ $item['judul'] }}</h3>
                <p class="mt-1 text-xs text-gray-500">{{ $item['isi'] }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ================= KATEGORI ================= --}}
<section class="mx-auto max-w-7xl px-6 pb-14">
    <div class="flex items-end justify-between">
        <h2 class="heading text-2xl">Belanja per kategori</h2>
        <a href="{{ route('katalog') }}" class="text-sm font-semibold text-brand underline">Semua kategori →</a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($kategori as $k)
            <a href="{{ route('katalog') }}" class="rounded-xl border border-line bg-cream p-4 transition hover:border-brand">
                <span class="grid h-8 w-8 place-items-center rounded-md bg-white text-sm font-bold text-brand">{{ $k['huruf'] }}</span>
                <p class="mt-3 text-sm font-semibold text-navy">{{ $k['nama'] }}</p>
                <p class="text-[11px] text-gray-500">{{ $k['isi'] }}</p>
            </a>
        @endforeach
    </div>
</section>

{{-- ================= BEST SELLER ================= --}}
<section class="mx-auto max-w-7xl px-6 pb-14">
    <p class="text-xs font-bold tracking-widest text-brand">BEST SELLER</p>
    <div class="flex items-end justify-between">
        <h2 class="heading text-2xl">Paling sering dibeli minggu ini</h2>
        <a href="{{ route('katalog') }}" class="text-sm font-semibold text-brand underline">Lihat semua →</a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($bestSeller as $p)
            <x-product-card :nama="$p['nama']" :kategori="$p['kategori']" :harga="$p['harga']"
                            :info="$p['info']" :gambar="$p['gambar'] ?? null" :bestSeller="true" />
        @endforeach
    </div>
</section>

{{-- ================= BANNER CETAK & AI ================= --}}
<section class="mx-auto grid max-w-7xl gap-6 px-6 pb-14 lg:grid-cols-[3fr_2fr]">
    <div class="rounded-2xl bg-navy p-8 text-white">
        <p class="text-xs font-bold tracking-widest text-white/60">LAYANAN CETAK DOKUMEN</p>
        <h3 class="mt-2 font-heading text-2xl font-bold">Kirim file dari rumah, tinggal ambil hasil cetaknya.</h3>
        <p class="mt-3 text-sm text-white/75">
            Unggah PDF/DOCX, atur jumlah salinan, halaman, dan catatan khusus. Tim toko akan menyiapkan hasil cetak
            setelah pembayaran terverifikasi.
        </p>
        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            <span class="rounded-md bg-white/10 px-3 py-1.5">Hitam-putih · Rp200/lembar</span>
            <span class="rounded-md bg-white/10 px-3 py-1.5">Berwarna · Rp1.000/lembar</span>
            <span class="rounded-md bg-white/10 px-3 py-1.5">Jilid · [HARGA]</span>
        </div>
        <a href="{{ route('cetak') }}" class="mt-6 inline-block rounded-lg bg-white px-5 py-3 text-sm font-semibold text-navy hover:bg-cream">
            Ajukan Cetak Sekarang
        </a>
    </div>

    <div class="rounded-2xl border border-line bg-cream-dark p-8">
        <p class="text-xs font-bold tracking-widest text-brand">AI CHATBOT</p>
        <h3 class="heading mt-2 text-2xl">Bingung pilih? Tanya asisten AI kami.</h3>
        <p class="mt-3 text-sm text-gray-600">
            Dapatkan rekomendasi produk sesuai budget, lalu masukkan langsung ke keranjang dari chat.
        </p>
        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            @foreach (['Harga termurah', 'Kualitas premium', 'Best seller'] as $chip)
                <span class="rounded-full border border-line bg-white px-3 py-1.5">{{ $chip }}</span>
            @endforeach
        </div>
        <a href="{{ route('chatbot') }}" class="btn-primary mt-6 text-sm">Mulai Chat</a>
    </div>
</section>

{{-- ================= INFO TOKO ================= --}}
<section class="mx-auto max-w-7xl px-6 pb-16">
    <div class="grid overflow-hidden rounded-2xl border border-line bg-white md:grid-cols-2">
        <div class="p-8">
            <h2 class="heading text-2xl">Ambil pesanan di toko</h2>
            <ul class="mt-6 space-y-5 text-sm">
                <li>
                    <p class="font-semibold text-navy">📍 Alamat</p>
                    <p class="text-gray-500">Jl. Pasanggrahan, Manggungjaya, Kec. Rajapolah, Kabupaten Tasikmalaya, Jawa Barat 46155</p>
                </li>
                <li>
                    <p class="font-semibold text-navy">🕘 Jam operasional</p>
                    <p class="text-gray-500">Senin-Minggu · [07.00 – 18.00]</p>
                </li>
                <li>
                    <p class="font-semibold text-navy">🧾 Syarat pengambilan</p>
                    <p class="text-gray-500">Tunjukkan Order ID / nota digital kepada kasir.</p>
                </li>
            </ul>
        </div>
        <iframe src="https://maps.google.com/maps?q=Q5MJ%2B967+Rajapolah,+Tasikmalaya&z=17&output=embed"
        class="h-full min-h-60 w-full border-0"
        allowfullscreen loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
</section>

@endsection

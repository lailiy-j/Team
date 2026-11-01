@extends('layouts.user')

@section('title', 'Katalog Produk · Teman Abadi Makmur')
@section('navbar-search', true)

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $kategori = [
        ['nama' => 'Alat Tulis',            'jumlah' => 42, 'cek' => true],
        ['nama' => 'Buku & Kertas',         'jumlah' => 31, 'cek' => true],
        ['nama' => 'Perlengkapan Sekolah',  'jumlah' => 18, 'cek' => false],
        ['nama' => 'Gambar & Seni',         'jumlah' => 15, 'cek' => false],
        ['nama' => 'Map & Arsip',           'jumlah' => 12, 'cek' => false],
        ['nama' => 'Aksesoris Meja',        'jumlah' => 10, 'cek' => false],
    ];

    $urutan = ['Best Seller', 'Harga Termurah', 'Harga Termahal', 'Terbaru'];

    // Tambahkan 'gambar' => 'images/produk/xxx.jpeg' kalau sudah ada fotonya
    $produk = [
        ['nama' => 'Buku Tulis 58 Lembar',        'kategori' => 'Buku & Kertas', 'harga' => 4000,  'stok' => 120, 'terjual' => '320+', 'best' => true,  'gambar' => 'images/produk/buku-tulis-58.jpeg'],
        ['nama' => 'Pulpen Gel 0.5 Hitam',        'kategori' => 'Alat Tulis',    'harga' => 3500,  'stok' => 96,  'terjual' => '280+', 'best' => true,  'gambar' => 'images/produk/pulpen-gel.jpeg'],
        ['nama' => 'Kertas HVS A4 70gsm (1 rim)', 'kategori' => 'Buku & Kertas', 'harga' => 52000, 'stok' => 40,  'terjual' => '150+', 'best' => true,  'gambar' => 'images/produk/hvs-a4.jpeg'],
        ['nama' => 'Pensil 2B Kayu',              'kategori' => 'Alat Tulis',    'harga' => 3000,  'stok' => 200, 'terjual' => '140+', 'best' => false],
        ['nama' => 'Spidol Whiteboard Hitam',     'kategori' => 'Alat Tulis',    'harga' => 8000,  'stok' => 55,  'terjual' => '90+',  'best' => false],
        ['nama' => 'Stabilo Highlighter Kuning',  'kategori' => 'Alat Tulis',    'harga' => 7500,  'stok' => 60,  'terjual' => '85+',  'best' => false],
        ['nama' => 'Penghapus Putih Kecil',       'kategori' => 'Alat Tulis',    'harga' => 2000,  'stok' => 150, 'terjual' => '210+', 'best' => false],
        ['nama' => 'Buku Folio Bergaris 50 Lbr',  'kategori' => 'Buku & Kertas', 'harga' => 9000,  'stok' => 45,  'terjual' => '70+',  'best' => false],
        ['nama' => 'Penggaris Besi 30 cm',        'kategori' => 'Alat Tulis',    'harga' => 6000,  'stok' => 35,  'terjual' => '60+',  'best' => false],
    ];
@endphp

@section('content')

{{-- ================= HEADER ================= --}}
<section class="bg-cream-dark">
    <div class="mx-auto max-w-7xl px-6 py-8">
        <p class="text-xs text-gray-500">
            <a href="{{ route('beranda') }}" class="text-brand underline">Beranda</a> / Katalog
        </p>
        <h1 class="heading mt-2 text-3xl">Katalog Produk</h1>
        <p class="mt-1 text-sm text-gray-600">Alat tulis &amp; perlengkapan sekolah — semua bisa diambil langsung di toko.</p>
    </div>
</section>

<div class="mx-auto grid max-w-7xl gap-8 px-6 py-8 lg:grid-cols-[240px_1fr]">

    {{-- ================= SIDEBAR FILTER ================= --}}
    <aside>
        <form class="card sticky top-24 space-y-5 p-5 text-sm">
            <div>
                <p class="mb-3 font-semibold text-navy">Kategori</p>
                <div class="space-y-2.5">
                    @foreach ($kategori as $k)
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="checkbox" class="h-4 w-4 accent-brand" @checked($k['cek'])>
                            <span class="flex-1">{{ $k['nama'] }}</span>
                            <span class="text-xs text-gray-400">{{ $k['jumlah'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-line pt-5">
                <p class="mb-3 font-semibold text-navy">Rentang harga</p>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-[11px] text-gray-500">Min</span>
                        <input type="number" placeholder="Rp0" class="w-full rounded-md border border-gray-200 px-2 py-1.5 text-sm">
                    </div>
                    <div>
                        <span class="text-[11px] text-gray-500">Maks</span>
                        <input type="number" placeholder="Rp100.000" class="w-full rounded-md border border-gray-200 px-2 py-1.5 text-sm">
                    </div>
                </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2 border-t border-line pt-5">
                <input type="checkbox" class="h-4 w-4 accent-brand" checked>
                Hanya stok tersedia
            </label>

            <button type="submit" class="btn-primary w-full py-2.5 text-sm">Terapkan Filter</button>
        </form>
    </aside>

    {{-- ================= DAFTAR PRODUK ================= --}}
    <section>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500">Menampilkan <b class="text-gray-800">{{ count($produk) }}</b> dari 128 produk</p>

            <div class="flex flex-wrap gap-2" id="urutan">
                @foreach ($urutan as $i => $u)
                    <button type="button"
                            class="rounded-full border px-4 py-1.5 text-xs font-medium transition
                                   {{ $i === 0 ? 'border-navy bg-navy text-white' : 'border-line bg-white hover:border-navy' }}">
                        {{ $u }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
            @foreach ($produk as $p)
                <x-product-card :nama="$p['nama']" :kategori="$p['kategori']" :harga="$p['harga']"
                                :info="'Stok ' . $p['stok'] . ' · Terjual ' . $p['terjual']"
                                :gambar="$p['gambar'] ?? null" :bestSeller="$p['best']" />
            @endforeach
        </div>

        {{-- Pagination --}}
        <nav class="mt-10 flex justify-center gap-2 text-sm">
            <a href="#" class="grid h-9 w-9 place-items-center rounded-md border border-line bg-white">‹</a>
            <a href="#" class="grid h-9 w-9 place-items-center rounded-md bg-brand font-semibold text-white">1</a>
            <a href="#" class="grid h-9 w-9 place-items-center rounded-md border border-line bg-white hover:border-brand">2</a>
            <a href="#" class="grid h-9 w-9 place-items-center rounded-md border border-line bg-white hover:border-brand">3</a>
            <a href="#" class="grid h-9 w-9 place-items-center rounded-md border border-line bg-white">›</a>
        </nav>
    </section>
</div>

{{-- Tombol urutan: ganti tombol aktif saat diklik (tampilan saja) --}}
<script>
    document.querySelectorAll('#urutan button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#urutan button').forEach(b => {
                b.classList.remove('border-navy', 'bg-navy', 'text-white');
                b.classList.add('border-line', 'bg-white');
            });
            btn.classList.remove('border-line', 'bg-white');
            btn.classList.add('border-navy', 'bg-navy', 'text-white');
        });
    });
</script>
@endsection

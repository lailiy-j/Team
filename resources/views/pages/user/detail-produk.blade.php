@extends('layouts.user')

@section('title', $produk['nama'] . ' · Teman Abadi Makmur')
@section('navbar-search', true)

{{-- Data dari ProductController@show: $produk, $terkait --}}
@php
    $fotoUtama = $produk['foto'][0] ?? null;
@endphp

@section('content')
<div class="mx-auto max-w-7xl px-6 py-6">

    {{-- Breadcrumb --}}
    <p class="text-xs text-gray-500">
        <a href="{{ route('beranda') }}" class="text-brand underline">Beranda</a> /
        <a href="{{ route('katalog') }}" class="text-brand underline">Katalog</a> /
        {{ $produk['kategori'] }} / {{ $produk['nama'] }}
    </p>

    <div class="mt-4 grid gap-10 lg:grid-cols-2">

        {{-- ================= GALERI FOTO ================= --}}
        <div>
            <div class="relative grid aspect-[4/3] place-items-center overflow-hidden rounded-2xl bg-cream-dark">
                @if ($produk['best'])
                    <span class="absolute left-3 top-3 z-10 rounded-full bg-brand px-3 py-1 text-xs font-bold text-white">Best Seller</span>
                @endif

                @if ($fotoUtama)
                    <img id="foto-utama" src="{{ asset($fotoUtama) }}" alt="{{ $produk['nama'] }}" class="h-full w-full object-cover">
                @else
                    <svg class="h-16 w-16 text-[#d9c3a0]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>
                    </svg>
                @endif
            </div>

            {{-- Thumbnail (selalu 4 kotak, yang kosong jadi placeholder) --}}
            <div class="mt-3 grid grid-cols-4 gap-3">
                @for ($i = 0; $i < 4; $i++)
                    @php $f = $produk['foto'][$i] ?? null; @endphp
                    <button type="button"
                            class="thumb aspect-square overflow-hidden rounded-xl bg-cream-dark {{ $i === 0 ? 'ring-2 ring-brand' : '' }}"
                            @if ($f) onclick="gantiFoto(this, '{{ asset($f) }}')" @endif>
                        @if ($f)
                            <img src="{{ asset($f) }}" alt="" class="h-full w-full object-cover">
                        @endif
                    </button>
                @endfor
            </div>
        </div>

        {{-- ================= INFO & PEMBELIAN ================= --}}
        <div>
            <p class="text-xs font-bold tracking-widest text-brand">{{ strtoupper($produk['kategori']) }}</p>
            <h1 class="heading mt-1 text-3xl">{{ $produk['nama'] }}</h1>
            <p class="mt-2 text-xs text-gray-500">
                Terjual {{ $produk['terjual'] }} ·
                {{-- Diperbarui live dari database (komponen x-stok-live) --}}
                <span data-stok-id="{{ $produk['id'] }}" data-stok-format="detail"
                      @class(['font-semibold', 'text-success' => $produk['stok'] > 0, 'text-red-600' => $produk['stok'] < 1])>
                    {{ $produk['stok'] > 0 ? 'Stok tersedia (' . $produk['stok'] . ')' : 'Stok habis' }}
                </span>
            </p>

            <p class="mt-5 font-heading text-3xl font-bold text-brand">
                Rp{{ number_format($produk['harga'], 0, ',', '.') }}
                <span class="font-sans text-sm font-normal text-gray-500">/ {{ $produk['satuan'] }}</span>
            </p>

            <hr class="my-5 border-line">

            {{-- Pilihan warna (hanya untuk produk yang punya varian warna) --}}
            @if (count($produk['warna']))
                <div class="mb-5">
                    <p class="text-sm font-semibold">Warna: <span id="warna-label" class="font-normal text-gray-500">{{ $produk['warna'][0]['nama'] }}</span></p>
                    <div class="mt-2 flex flex-wrap gap-2" id="warna">
                        @foreach ($produk['warna'] as $i => $w)
                            <button type="button" data-nama="{{ $w['nama'] }}"
                                    class="flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm transition
                                           {{ $i === 0 ? 'border-brand bg-red-50' : 'border-line bg-white hover:border-brand' }}">
                                <span class="h-3 w-3 rounded-full" style="background: {{ $w['kode'] }}"></span>
                                {{ $w['nama'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Jumlah --}}
            <p class="text-sm font-semibold">Jumlah</p>
            <div class="mt-2 flex items-center gap-4">
                <div class="flex items-center overflow-hidden rounded-lg border border-line">
                    <button type="button" onclick="ubahJumlah(-1)" class="h-9 w-9 bg-gray-50 hover:bg-gray-100">−</button>
                    <input id="jumlah" type="number" value="1" min="1" max="{{ max(1, $produk['stok']) }}" data-stok-max="{{ $produk['id'] }}"
                           class="h-9 w-12 border-x border-line text-center text-sm outline-none" oninput="hitungSubtotal()">
                    <button type="button" onclick="ubahJumlah(1)" class="h-9 w-9 bg-gray-50 hover:bg-gray-100">+</button>
                </div>
                <p class="text-sm text-gray-500">Subtotal <b id="subtotal" class="text-gray-900"></b></p>
            </div>

            {{-- Tombol --}}
            <form method="POST" action="{{ route('keranjang.store') }}" class="mt-6 grid grid-cols-2 gap-3"
                  onsubmit="this.qty.value = document.getElementById('jumlah').value; this.warna.value = document.getElementById('warna-label')?.textContent ?? '';">
                @csrf
                <input type="hidden" name="product_id" value="{{ $produk['id'] }}">
                <input type="hidden" name="qty" value="1">
                <input type="hidden" name="warna" value="">
                <button type="submit" name="aksi" value="keranjang" class="btn-outline text-sm disabled:cursor-not-allowed disabled:opacity-40" data-stok-btn="{{ $produk['id'] }}" @disabled($produk['stok'] < 1)>+ Tambah ke Keranjang</button>
                <button type="submit" name="aksi" value="beli" class="btn-primary text-sm disabled:cursor-not-allowed disabled:opacity-40" data-stok-btn="{{ $produk['id'] }}" @disabled($produk['stok'] < 1)>Beli Sekarang</button>
            </form>

            <div class="mt-4 flex gap-3 rounded-xl bg-cream-dark p-4 text-xs">
                <span>🏠</span>
                <div>
                    <p class="font-semibold text-navy">Ambil di toko (pick-up)</p>
                    <p class="text-gray-600">Siap diambil setelah pembayaran terverifikasi. Tunjukkan Order ID di kasir.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= DESKRIPSI & SPESIFIKASI ================= --}}
    <section class="card mt-12">
        <div class="border-b border-line px-6">
            <span class="inline-block border-b-2 border-brand py-3 text-sm font-semibold text-brand">Deskripsi &amp; Spesifikasi</span>
        </div>
        <div class="grid gap-8 p-6 md:grid-cols-2">
            <p class="text-sm leading-relaxed text-gray-600">{{ $produk['deskripsi'] ?: 'Belum ada deskripsi untuk produk ini.' }}</p>
            <dl class="text-sm">
                @foreach ($produk['spesifikasi'] as $label => $nilai)
                    <div class="flex border-b border-line py-2.5 last:border-0">
                        <dt class="w-1/2 text-gray-500">{{ $label }}</dt>
                        <dd class="w-1/2 font-semibold">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ================= SERING DIBELI BERSAMA ================= --}}
    <section class="mt-12 pb-10">
        <h2 class="heading text-2xl">Sering dibeli bersama</h2>
        <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($terkait as $t)
                <x-product-card :nama="$t['nama']" :harga="$t['harga']" :gambar="$t['gambar']" :slug="$t['slug']" :id="$t['id']" />
            @endforeach
        </div>
    </section>
</div>

<script>
    const HARGA = {{ $produk['harga'] }};
    let STOK = {{ $produk['stok'] }};

    // Stok diperbarui live dari database; jumlah yang dipilih ikut dibatasi
    document.addEventListener('stok-live', e => {
        const baru = e.detail[{{ $produk['id'] }}];
        if (baru === undefined) return;
        STOK = baru;
        const input = document.getElementById('jumlah');
        if (parseInt(input.value) > Math.max(1, STOK)) {
            input.value = Math.max(1, STOK);
            hitungSubtotal();
        }
    });

    function rupiah(angka) {
        return 'Rp' + angka.toLocaleString('id-ID');
    }

    function hitungSubtotal() {
        const jumlah = parseInt(document.getElementById('jumlah').value) || 0;
        document.getElementById('subtotal').textContent = rupiah(jumlah * HARGA);
    }

    function ubahJumlah(delta) {
        const input = document.getElementById('jumlah');
        const baru = Math.min(Math.max(1, STOK), Math.max(1, (parseInt(input.value) || 1) + delta));
        input.value = baru;
        hitungSubtotal();
    }

    function gantiFoto(tombol, src) {
        document.getElementById('foto-utama').src = src;
        document.querySelectorAll('.thumb').forEach(t => t.classList.remove('ring-2', 'ring-brand'));
        tombol.classList.add('ring-2', 'ring-brand');
    }

    // Pilihan warna
    document.querySelectorAll('#warna button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#warna button').forEach(b => {
                b.classList.remove('border-brand', 'bg-red-50');
                b.classList.add('border-line', 'bg-white');
            });
            btn.classList.remove('border-line', 'bg-white');
            btn.classList.add('border-brand', 'bg-red-50');
            document.getElementById('warna-label').textContent = btn.dataset.nama;
        });
    });

    hitungSubtotal();
</script>
@endsection

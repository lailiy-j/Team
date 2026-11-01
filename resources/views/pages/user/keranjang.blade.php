@extends('layouts.checkout')

@section('title', 'Keranjang Belanja · Teman Abadi Makmur')
@section('step', '1')

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $items = [
        ['nama' => 'Pulpen Gel 0.5 mm',     'varian' => 'Tinta hitam', 'harga' => 3500,  'qty' => 2, 'gambar' => 'images/produk/pulpen-gel.jpeg'],
        ['nama' => 'Buku Tulis 58 Lembar',  'varian' => 'Bergaris',    'harga' => 4000,  'qty' => 3, 'gambar' => 'images/produk/buku-tulis-58.jpeg'],
        ['nama' => 'Kertas HVS A4 70gsm',   'varian' => '1 rim',       'harga' => 52000, 'qty' => 1, 'gambar' => 'images/produk/hvs-a4.jpeg'],
    ];

    $cetak = [
        'file'   => 'Makalah_Biologi.pdf',
        'detail' => 'Hitam-putih · Hal. 1–24 · 2 salinan · Catatan: "dijilid"',
        'harga'  => 9600,
    ];
@endphp

@section('content')
<a href="{{ route('katalog') }}" class="text-xs font-semibold text-brand">← Lanjut belanja</a>
<h1 class="heading mt-2 text-3xl">
    Keranjang Belanja <span class="font-sans text-base font-normal text-gray-500">(<span id="jumlah-item"></span> item)</span>
</h1>

<div class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_320px]">

    {{-- ================= DAFTAR ITEM ================= --}}
    <div class="space-y-4">
        <div class="card divide-y divide-line px-4" id="daftar-item">
            @foreach ($items as $item)
                <div class="item flex flex-wrap items-center gap-4 py-4" data-harga="{{ $item['harga'] }}">
                    <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg bg-cream-dark">
                        @if (! empty($item['gambar']))
                            <img src="{{ asset($item['gambar']) }}" alt="" class="h-full w-full object-cover">
                        @endif
                    </div>

                    <div class="min-w-40 flex-1">
                        <p class="font-semibold text-gray-900">{{ $item['nama'] }}</p>
                        <p class="text-xs text-gray-500">{{ $item['varian'] }}</p>
                        <p class="text-sm font-bold text-brand">Rp{{ number_format($item['harga'], 0, ',', '.') }}</p>
                    </div>

                    <div class="flex items-center overflow-hidden rounded-lg border border-line">
                        <button type="button" class="btn-kurang h-8 w-8 bg-gray-50 hover:bg-gray-100">−</button>
                        <input type="number" value="{{ $item['qty'] }}" min="1" class="qty h-8 w-10 border-x border-line text-center text-sm outline-none">
                        <button type="button" class="btn-tambah h-8 w-8 bg-gray-50 hover:bg-gray-100">+</button>
                    </div>

                    <p class="subtotal w-24 text-right font-bold"></p>

                    <button type="button" class="btn-hapus text-gray-400 hover:text-brand" aria-label="Hapus">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                    </button>
                </div>
            @endforeach
        </div>

        {{-- Item layanan cetak --}}
        @if ($cetak)
            <div class="card flex flex-wrap items-center gap-4 p-4">
                <span class="grid h-11 w-11 place-items-center rounded-lg bg-navy text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v8H6z"/></svg>
                </span>
                <div class="min-w-40 flex-1">
                    <p class="font-semibold">Cetak Dokumen · {{ $cetak['file'] }}</p>
                    <p class="text-xs text-gray-500">{{ $cetak['detail'] }}</p>
                </div>
                <a href="{{ route('cetak') }}" class="text-sm font-semibold text-brand underline">Ubah</a>
                <p class="w-24 text-right font-bold">Rp{{ number_format($cetak['harga'], 0, ',', '.') }}</p>
            </div>
        @endif

        <a href="{{ route('cetak') }}"
           class="block rounded-2xl border-2 border-dashed border-[#e3d2b3] py-4 text-center text-sm font-semibold text-navy hover:bg-cream-dark">
            + Tambah layanan cetak dokumen
        </a>
    </div>

    {{-- ================= RINGKASAN ================= --}}
    <aside class="card p-5">
        <h2 class="heading text-lg">Ringkasan Belanja</h2>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-gray-500">Produk (<span id="ringkas-qty"></span>)</dt><dd id="ringkas-produk"></dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Layanan cetak</dt><dd>Rp{{ number_format($cetak['harga'] ?? 0, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Ongkos kirim</dt><dd class="font-semibold text-success">Pick-up · Rp0</dd></div>
        </dl>
        <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
            <span class="font-semibold">Total</span>
            <span id="ringkas-total" class="font-heading text-2xl font-bold text-brand"></span>
        </div>
        <a href="{{ route('checkout') }}" class="btn-primary mt-4 w-full">Checkout</a>
        <p class="mt-3 text-xs text-gray-500">Pesanan diambil langsung di toko. Order ID terbit setelah pembayaran QRIS terverifikasi.</p>
    </aside>
</div>

<script>
    const HARGA_CETAK = {{ $cetak['harga'] ?? 0 }};
    const rupiah = n => 'Rp' + n.toLocaleString('id-ID');

    function hitung() {
        let totalQty = 0, totalProduk = 0;
        document.querySelectorAll('.item').forEach(row => {
            const qty = Math.max(1, parseInt(row.querySelector('.qty').value) || 1);
            row.querySelector('.qty').value = qty;
            const sub = qty * parseInt(row.dataset.harga);
            row.querySelector('.subtotal').textContent = rupiah(sub);
            totalQty += qty;
            totalProduk += sub;
        });
        document.getElementById('jumlah-item').textContent = totalQty;
        document.getElementById('ringkas-qty').textContent = totalQty;
        document.getElementById('ringkas-produk').textContent = rupiah(totalProduk);
        document.getElementById('ringkas-total').textContent = rupiah(totalProduk + HARGA_CETAK);
    }

    document.querySelectorAll('.item').forEach(row => {
        const input = row.querySelector('.qty');
        row.querySelector('.btn-kurang').onclick = () => { input.value = Math.max(1, input.value - 1); hitung(); };
        row.querySelector('.btn-tambah').onclick = () => { input.value = +input.value + 1; hitung(); };
        row.querySelector('.btn-hapus').onclick = () => { row.remove(); hitung(); };
        input.oninput = hitung;
    });

    hitung();
</script>
@endsection

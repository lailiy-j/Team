@extends('layouts.checkout')

@section('title', 'Nota Digital · Teman Abadi Makmur')
@section('step', '3')

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $nota = [
        'order_id' => 'AM-241020-0187',
        'waktu'    => '20 Okt 2026, 00:42 WIB',
        'nama'     => 'Ainun Rara',
        'metode'   => 'QRIS Toko · bukti diverifikasi admin',
        'ambil'    => '[ALAMAT TOKO], Tasikmalaya',
        'status'   => 2, // 1 Dibayar, 2 Diproses, 3 Siap Diambil, 4 Selesai
        'items'    => [
            ['nama' => 'Pulpen Gel 0.5 mm × 2',                     'harga' => 7000],
            ['nama' => 'Buku Tulis 58 Lembar × 3',                  'harga' => 12000],
            ['nama' => 'Kertas HVS A4 70gsm × 1',                   'harga' => 52000],
            ['nama' => 'Cetak · Makalah_Biologi.pdf (24 hal × 2)', 'harga' => 9600],
        ],
    ];
    // Demo: /nota?menunggu=1 → tampilan setelah bukti dikirim, sebelum diverifikasi admin
    $menunggu = request()->boolean('menunggu');
    if ($menunggu) {
        $nota['status'] = 0;
    }

    $total = array_sum(array_column($nota['items'], 'harga'));

    $tahap = [
        1 => ['label' => 'Dibayar',      'ket' => 'terverifikasi'],
        2 => ['label' => 'Diproses',     'ket' => 'sedang disiapkan'],
        3 => ['label' => 'Siap Diambil', 'ket' => ''],
        4 => ['label' => 'Selesai',      'ket' => ''],
    ];
@endphp

@section('content')
<div class="mx-auto max-w-2xl">

    {{-- ================= JUDUL ================= --}}
    <div class="text-center print:hidden">
        @if ($menunggu)
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-amber-400 text-2xl text-white">⏳</span>
            <h1 class="heading mt-4 text-3xl">Bukti pembayaran terkirim!</h1>
            <p class="mt-2 text-sm text-gray-600">Admin sedang memverifikasi pembayaranmu. Order ID akan terbit setelah terverifikasi.</p>
        @else
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-success text-2xl text-white">✓</span>
            <h1 class="heading mt-4 text-3xl">Pembayaran terverifikasi!</h1>
            <p class="mt-2 text-sm text-gray-600">Simpan nota ini. Tunjukkan Order ID ke kasir saat mengambil pesanan.</p>
        @endif
    </div>

    {{-- ================= KARTU NOTA ================= --}}
    <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow-lg">
        <div class="flex items-center justify-between bg-navy px-6 py-4 text-white">
            <div class="flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-md bg-white">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="h-7 w-7 object-contain">
                </span>
                <div class="leading-tight">
                    <p class="text-sm font-bold">NOTA DIGITAL</p>
                    <p class="text-[11px] text-white/70">Abadi Makmur · Stationery &amp; Printing</p>
                </div>
            </div>
            @if ($menunggu)
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-warning">MENUNGGU VERIFIKASI</span>
            @else
                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-success">LUNAS · QRIS</span>
            @endif
        </div>

        {{-- Order ID + QR (hanya muncul setelah diverifikasi) --}}
        @if ($menunggu)
        <div class="border-b-2 border-dashed border-line px-6 py-5">
            <p class="text-[11px] font-bold tracking-widest text-gray-500">ORDER ID</p>
            <p class="font-heading text-2xl font-bold text-gray-300">Menunggu verifikasi…</p>
            <p class="mt-1 text-xs text-gray-500">Dikirim {{ $nota['waktu'] }} · a.n. {{ $nota['nama'] }}</p>
        </div>
        @else
        <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-dashed border-line px-6 py-5">
            <div>
                <p class="text-[11px] font-bold tracking-widest text-gray-500">ORDER ID</p>
                <p id="order-id" class="font-heading text-4xl font-extrabold text-brand">{{ $nota['order_id'] }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $nota['waktu'] }} · a.n. {{ $nota['nama'] }}</p>
                <button type="button" onclick="salinOrderId(this)"
                        class="mt-3 rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream print:hidden">
                    ⧉ Salin Order ID
                </button>
            </div>
            <div class="rounded-xl border border-line p-2"><x-qr class="h-24 w-24" /></div>
        </div>
        @endif

        {{-- Status pesanan --}}
        <div class="border-b border-line px-6 py-5">
            <p class="text-sm font-semibold text-navy">Status pesanan</p>
            <ol class="mt-4 grid grid-cols-4 text-center">
                @foreach ($tahap as $no => $t)
                    <li>
                        @if ($no < $nota['status'])
                            <span class="mx-auto grid h-7 w-7 place-items-center rounded-full bg-success text-xs text-white">✓</span>
                        @elseif ($no === $nota['status'])
                            <span class="mx-auto grid h-7 w-7 place-items-center rounded-full bg-navy text-xs font-bold text-white">{{ $no }}</span>
                        @else
                            <span class="mx-auto grid h-7 w-7 place-items-center rounded-full border-2 border-line text-xs text-gray-500">{{ $no }}</span>
                        @endif
                        <p class="mt-2 text-xs {{ $no <= $nota['status'] ? 'font-bold text-gray-900' : 'text-gray-500' }}">{{ $t['label'] }}</p>
                        @if ($no <= $nota['status'] && $t['ket'])
                            <p class="text-[11px] text-gray-400">{{ $t['ket'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>

        {{-- Rincian --}}
        <div class="px-6 py-5 text-sm">
            <ul class="space-y-2 border-b border-line pb-4">
                @foreach ($nota['items'] as $item)
                    <li class="flex justify-between gap-3"><span>{{ $item['nama'] }}</span><span>Rp{{ number_format($item['harga'], 0, ',', '.') }}</span></li>
                @endforeach
            </ul>
            <div class="mt-4 flex items-center justify-between">
                <span class="font-semibold">{{ $menunggu ? 'Total' : 'Total dibayar' }}</span>
                <span class="font-heading text-2xl font-bold text-brand">Rp{{ number_format($total, 0, ',', '.') }}</span>
            </div>
            <div class="mt-2 flex justify-between text-xs text-gray-500"><span>Metode</span><span>{{ $nota['metode'] }}</span></div>
            <div class="mt-1 flex justify-between text-xs text-gray-500"><span>Pengambilan</span><span>{{ $nota['ambil'] }}</span></div>
        </div>
    </div>

    {{-- ================= TOMBOL ================= --}}
    <div class="mt-6 grid gap-3 sm:grid-cols-2 print:hidden">
        @if ($menunggu)
            <a href="{{ route('beranda') }}" class="btn-primary">Belanja Lagi</a>
        @else
            <button type="button" onclick="window.print()" class="btn-primary">Unduh Nota (PDF)</button>
        @endif
        <a href="{{ route('akun') }}" class="btn-outline">Pantau Status Pesanan</a>
    </div>
    <p class="mt-5 text-center print:hidden">
        <a href="{{ route('beranda') }}" class="text-sm font-semibold text-brand underline">Kembali ke beranda</a>
    </p>
</div>

<script>
    function salinOrderId(btn) {
        navigator.clipboard.writeText(document.getElementById('order-id').textContent.trim());
        const asli = btn.textContent;
        btn.textContent = '✓ Tersalin';
        setTimeout(() => btn.textContent = asli, 1500);
    }
</script>
@endsection

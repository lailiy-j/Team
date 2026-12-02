@extends('layouts.checkout')

@section('title', 'Nota Digital · Teman Abadi Makmur')
@section('step', '3')

{{-- Data dari NotaController@show: $nota, $menunggu, $qr (SVG berisi Order ID, null kalau belum terbit) --}}
@php
    $total = $nota['total'];
    $ditolak = $nota['ditolak'];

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
        @if ($ditolak)
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-brand text-2xl text-white">✕</span>
            <h1 class="heading mt-4 text-3xl">Pembayaran ditolak</h1>
            <p class="mt-2 text-sm text-gray-600">Alasan: <b>{{ $nota['alasan'] }}</b></p>
            <p class="mt-1 text-sm text-gray-600">Unggah ulang bukti pembayaran yang benar. Isi pesananmu tetap tersimpan.</p>

            @if ($nota['bisa_unggah_ulang'])
            <form method="POST" action="{{ route('nota.unggah-ulang', $nota['id']) }}" enctype="multipart/form-data"
                  class="mx-auto mt-5 max-w-md rounded-xl border border-line bg-white p-4 text-left"
                  onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Mengirim...';">
                @csrf
                <label class="label text-xs" for="bukti">Bukti pembayaran baru <span class="text-brand">*</span></label>
                <input type="file" name="bukti" id="bukti" accept="image/*" required
                       class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-cream-dark file:px-4 file:py-2 file:font-semibold">
                @error('bukti')
                    <p class="mt-2 text-xs text-brand">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs text-gray-500">Gambar JPG/PNG, maks. 5 MB · bayar tepat Rp{{ number_format($nota['total'], 0, ',', '.') }}</p>
                <button type="submit" class="btn-primary mt-4 w-full">Kirim Ulang Bukti</button>
            </form>
            @endif
        @elseif ($menunggu)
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
            @if ($ditolak)
                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-brand">DITOLAK</span>
            @elseif ($menunggu)
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-warning">MENUNGGU VERIFIKASI</span>
            @else
                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-success">LUNAS · QRIS</span>
            @endif
        </div>

        {{-- Order ID + QR (hanya muncul setelah diverifikasi) --}}
        @if ($menunggu || $ditolak)
        <div class="border-b-2 border-dashed border-line px-6 py-5">
            <p class="text-[11px] font-bold tracking-widest text-gray-500">ORDER ID</p>
            <p class="font-heading text-2xl font-bold text-gray-300">{{ $ditolak ? 'Tidak terbit' : 'Menunggu verifikasi…' }}</p>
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
            {{-- QR berisi Order ID, di-scan admin saat pengambilan --}}
            <div class="rounded-xl border border-line p-2">{!! $qr !!}</div>
        </div>
        @endif

        {{-- Status pesanan --}}
        <div class="border-b border-line px-6 py-5 {{ $ditolak ? 'hidden' : '' }}">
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
                <span class="font-semibold">{{ $menunggu || $ditolak ? 'Total' : 'Total dibayar' }}</span>
                <span class="font-heading text-2xl font-bold text-brand">Rp{{ number_format($total, 0, ',', '.') }}</span>
            </div>
            <div class="mt-2 flex justify-between text-xs text-gray-500"><span>Metode</span><span>{{ $nota['metode'] }}</span></div>
            <div class="mt-1 flex justify-between text-xs text-gray-500"><span>Pengambilan</span><span>{{ $nota['ambil'] }}</span></div>
        </div>
    </div>

    {{-- ================= TOMBOL ================= --}}
    <div class="mt-6 grid gap-3 sm:grid-cols-2 print:hidden">
        @if ($menunggu || $ditolak)
            <a href="{{ route('beranda') }}" class="btn-primary">Belanja Lagi</a>
        @else
            <a href="{{ route('nota.pdf', $nota['id']) }}" class="btn-primary">Unduh Nota (PDF)</a>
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

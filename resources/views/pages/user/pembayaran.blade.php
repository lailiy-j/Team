@extends('layouts.checkout')

@section('title', 'Checkout & Pembayaran · Teman Abadi Makmur')
@section('step', '2')

{{-- Data dari CheckoutController@create: $rincian, $total, $pemesan, $qrisToko --}}

@section('content')
<a href="{{ route('keranjang') }}" class="text-xs font-semibold text-brand">← Kembali ke keranjang</a>
<h1 class="heading mt-2 text-3xl">Checkout &amp; Pembayaran</h1>

@if ($errors->any())
    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        @foreach ($errors->all() as $e)
            <p>{{ $e }}</p>
        @endforeach
    </div>
@endif

<form action="{{ route('checkout.store') }}" method="POST" enctype="multipart/form-data"
      class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_320px]"
      onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Mengirim...';">
    @csrf

    <div class="space-y-5">
        {{-- ================= 1. DATA PEMESAN ================= --}}
        <section class="card p-5">
            <h2 class="heading text-lg">1. Data pemesan</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label text-xs">Nama lengkap</label>
                    <input type="text" name="nama" value="{{ old('nama', $pemesan['nama']) }}" class="input" required>
                </div>
                <div>
                    <label class="label text-xs">No. WhatsApp</label>
                    <input type="tel" name="whatsapp" value="{{ old('whatsapp', $pemesan['whatsapp']) }}" placeholder="081234567890" class="input" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label text-xs">Catatan untuk toko (opsional)</label>
                    <input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="255" placeholder="Contoh: saya ambil sore hari" class="input">
                </div>
            </div>
        </section>

        {{-- ================= 2. PENGAMBILAN ================= --}}
        <section class="card p-5">
            <h2 class="heading text-lg">2. Pengambilan</h2>
            <div class="mt-4 flex gap-3 rounded-xl border-2 border-navy bg-slate-50 p-4">
                <span>🏠</span>
                <div class="text-sm">
                    <p><b>Ambil di toko Abadi Makmur</b> · gratis</p>
                    <p class="text-gray-500">{{ config('app.alamat_toko') }} · {{ config('app.jam_toko') }}</p>
                </div>
            </div>
        </section>

        {{-- ================= 3. PEMBAYARAN (QRIS Toko + unggah bukti) ================= --}}
        <section class="card p-5">
            <h2 class="heading text-lg">3. Pembayaran</h2>
            <p class="mt-1 text-sm text-gray-500">Scan QRIS toko, bayar sesuai nominal, lalu unggah bukti pembayaran.</p>

            <div class="mt-4 flex flex-wrap items-start gap-6 rounded-xl bg-cream-dark/60 p-5">
                {{-- QRIS asli toko: simpan gambarnya di public/images/qris-toko.png --}}
                <div class="rounded-xl border border-line bg-white p-3">
                    @if ($qrisToko)
                        <img src="{{ asset($qrisToko) }}" class="h-44 w-44 object-contain" alt="QRIS Toko Abadi Makmur">
                    @else
                        <x-qr class="h-40 w-40" color="#12364f" />
                        <p class="mt-1 text-center text-[10px] text-brand">Contoh · QRIS toko belum dipasang</p>
                    @endif
                </div>

                {{-- basis-48: turun ke bawah QRIS di HP; min-w-0: tidak memaksa lebar di HP kecil (320px) --}}
                <div class="min-w-0 flex-1 basis-48">
                    <p class="text-xs font-bold tracking-wide text-gray-600">QRIS TOKO ABADI MAKMUR</p>
                    <p class="mt-1 font-heading text-3xl font-bold text-brand">Rp{{ number_format($total, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500">Bayar <b>tepat sesuai nominal</b> agar mudah dicocokkan admin.</p>

                    <label class="label mt-4 text-xs">Unggah bukti pembayaran <span class="text-brand">*</span></label>
                    <label id="dropzone" class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#e3d2b3] bg-white px-4 py-5 text-center hover:bg-cream">
                        <input type="file" name="bukti" id="bukti" accept="image/*" class="sr-only" required>
                        <span class="text-xl text-brand">⬆</span>
                        <span id="nama-file" class="mt-1 text-sm font-semibold text-navy">Pilih screenshot bukti transfer</span>
                        <span class="text-[11px] text-gray-500">JPG / PNG · maks. 5 MB</span>
                    </label>
                    <img id="preview" class="mt-3 hidden max-h-48 rounded-lg border border-line" alt="Preview bukti">
                </div>
            </div>

            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-warning">
                <b>Setelah bukti dikirim,</b> admin akan memverifikasi nominal &amp; waktu transfer.
                Order ID terbit setelah pembayaran terverifikasi, dan statusnya bisa dipantau di halaman Akun.
            </div>
        </section>
    </div>

    {{-- ================= RINCIAN PESANAN ================= --}}
    <aside class="card p-5">
        <h2 class="heading text-lg">Rincian Pesanan</h2>
        <ul class="mt-4 space-y-2.5 text-sm">
            @foreach ($rincian as $r)
                <li class="flex justify-between gap-3">
                    <span>{{ $r['nama'] }}
                        @isset($r['ket'])<span class="block text-[11px] text-gray-400">{{ $r['ket'] }}</span>@endisset
                    </span>
                    <span>Rp{{ number_format($r['harga'], 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-4 flex justify-between border-t border-line pt-4 text-sm">
            <span class="text-gray-500">Pengambilan</span>
            <span class="font-semibold text-success">Pick-up · Rp0</span>
        </div>
        <div class="mt-3 flex items-center justify-between">
            <span class="font-semibold">Total bayar</span>
            <span class="font-heading text-2xl font-bold text-brand">Rp{{ number_format($total, 0, ',', '.') }}</span>
        </div>
        <button type="submit" class="btn-primary mt-4 w-full">Kirim Bukti Pembayaran</button>
        <p class="mt-3 text-xs text-gray-500">
            Dengan melanjutkan, kamu menyetujui syarat pengambilan: barang diambil di toko dengan menunjukkan Order ID.
        </p>
    </aside>
</form>

<script>
    // Tampilkan nama file & preview bukti yang dipilih
    document.getElementById('bukti').addEventListener('change', e => {
        const file = e.target.files[0];
        if (!file) return;
        document.getElementById('nama-file').textContent = file.name;
        const preview = document.getElementById('preview');
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    });
</script>
@endsection

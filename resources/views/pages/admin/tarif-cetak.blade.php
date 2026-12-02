@extends('layouts.admin')

@section('title', 'Tarif Cetak dan QRIS')

@section('header-right')
    <p class="text-sm text-gray-500">Dipakai halaman Layanan Cetak, AI Chatbot &amp; Checkout</p>
@endsection

{{-- Data dari Admin\PrintRateController@edit: $tarif (['bw' => 200, 'warna' => 1000]), $jenis --}}

@section('content')
<div class="grid items-start gap-6 xl:grid-cols-[1fr_380px]">

    {{-- ================= FORM TARIF ================= --}}
    <form method="POST" action="{{ route('admin.tarif.update') }}" class="card p-6"
          onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Menyimpan...';">
        @csrf
        @method('PUT')
        <h2 class="heading text-xl">Tarif per halaman</h2>
        <p class="mt-1 text-sm text-gray-500">Harga cetak = jumlah halaman × jumlah salinan × tarif. Biaya jilid/finishing tetap dikonfirmasi langsung ke pelanggan.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $e)
                    <p>{{ $e }}</p>
                @endforeach
            </div>
        @endif

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            @foreach ($jenis as $kode => $label)
                <div>
                    <label class="label" for="tarif-{{ $kode }}">{{ $label }} (Rp / halaman)</label>
                    <input id="tarif-{{ $kode }}" name="{{ $kode }}" type="number" min="0" max="100000" required
                           value="{{ old($kode, $tarif[$kode]) }}" class="input tarif" data-jenis="{{ $kode }}">
                </div>
            @endforeach
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="btn-primary">Simpan Tarif</button>
        </div>
    </form>

    <div class="space-y-6">
    {{-- ================= QRIS TOKO ================= --}}
    <form method="POST" action="{{ route('admin.qris.update') }}" enctype="multipart/form-data" class="card p-6"
          onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Mengunggah...';">
        @csrf
        <h2 class="heading text-lg">QRIS toko</h2>
        <p class="mt-1 text-sm text-gray-500">Tampil di halaman checkout untuk dibayar pelanggan.</p>

        <div class="mt-4 grid place-items-center rounded-xl border border-line bg-white p-3">
            @if ($qris)
                <img id="preview-qris" src="{{ asset($qris) }}" class="h-44 w-44 object-contain" alt="QRIS toko">
            @else
                <img id="preview-qris" class="hidden h-44 w-44 object-contain" alt="QRIS toko">
                <p id="teks-qris" class="py-10 text-center text-sm text-brand">Belum ada QRIS. Checkout masih menampilkan QR contoh.</p>
            @endif
        </div>

        @if ($errors->qris->any())
            <p class="mt-3 text-sm text-brand">{{ $errors->qris->first() }}</p>
        @endif

        <input type="file" name="qris" id="input-qris" accept="image/png,image/jpeg,image/webp" required
               class="mt-4 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-cream-dark file:px-4 file:py-2 file:font-semibold">
        <p class="mt-1 text-xs text-gray-500">PNG/JPG/WEBP, maks. 2 MB.</p>
        <button type="submit" class="btn-primary mt-4 w-full">Simpan QRIS</button>
    </form>

    {{-- ================= CONTOH PERHITUNGAN ================= --}}
    <div class="card p-6">
        <h2 class="heading text-lg">Contoh perhitungan</h2>
        <p class="mt-1 text-sm text-gray-500">Dokumen 10 halaman × 2 salinan:</p>
        <dl class="mt-4 space-y-2 text-sm">
            @foreach ($jenis as $kode => $label)
                <div class="flex justify-between">
                    <dt class="text-gray-600">{{ $label }}</dt>
                    <dd class="font-semibold" id="contoh-{{ $kode }}"></dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2.5 text-xs text-warning">
            Tarif baru berlaku untuk pengajuan cetak berikutnya. Cetak yang masih di keranjang pelanggan ikut memakai tarif baru saat checkout.
        </p>
    </div>
    </div>
</div>

<script>
    // Contoh perhitungan ikut berubah saat tarif diketik (tampilan saja)
    function hitungContoh() {
        document.querySelectorAll('.tarif').forEach(input => {
            const tarif = parseInt(input.value) || 0;
            document.getElementById('contoh-' + input.dataset.jenis).textContent = rupiah(10 * 2 * tarif);
        });
    }
    document.querySelectorAll('.tarif').forEach(i => i.addEventListener('input', hitungContoh));
    hitungContoh();

    // Pratinjau QRIS sebelum disimpan
    document.getElementById('input-qris').addEventListener('change', e => {
        const file = e.target.files[0];
        if (!file) return;
        const img = document.getElementById('preview-qris');
        img.src = URL.createObjectURL(file);
        img.classList.remove('hidden');
        document.getElementById('teks-qris')?.remove();
    });

    @if (session('success'))
        toast(@json(session('success')));
    @endif
</script>
@endsection

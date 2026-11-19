@extends('layouts.admin')

@section('title', 'Tarif Cetak')

@section('header-right')
    <p class="text-sm text-gray-500">Dipakai halaman Layanan Cetak &amp; AI Chatbot</p>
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

    @if (session('success'))
        toast(@json(session('success')));
    @endif
</script>
@endsection

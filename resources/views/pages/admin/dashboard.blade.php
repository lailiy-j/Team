@extends('layouts.admin')

@section('title', 'Dashboard')

@section('header-right')
    <div class="flex items-center gap-4">
        <span class="hidden text-sm text-gray-500 sm:inline">Selasa, 20 Okt 2026</span>
        <button type="button" class="relative grid h-11 w-11 place-items-center rounded-lg border border-line hover:bg-cream" aria-label="Notifikasi">
            <svg class="h-5 w-5 text-navy" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0"/></svg>
            <span class="absolute right-2.5 top-2.5 h-2 w-2 rounded-full bg-brand"></span>
        </button>
        <div class="flex items-center gap-2">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-cream-dark text-sm font-bold text-brand">AD</span>
            <span class="text-sm font-semibold">Admin Toko</span>
        </div>
    </div>
@endsection

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $statistik = [
        ['label' => 'Pesanan hari ini',   'nilai' => '18',       'ket' => '12 web · 6 chatbot',        'warna' => 'text-navy'],
        ['label' => 'Menunggu verifikasi','nilai' => '4',        'ket' => 'Bukti QRIS perlu dicek',    'warna' => 'text-brand'],
        ['label' => 'Siap diambil',       'nilai' => '6',        'ket' => 'Menunggu pelanggan datang', 'warna' => 'text-success'],
        ['label' => 'Pendapatan hari ini','nilai' => 'Rp1,24 jt','ket' => 'Dari 14 pesanan lunas',     'warna' => 'text-navy'],
    ];

    $grafik = [
        ['hari' => 'Rab', 'web' => 14, 'chatbot' => 6],
        ['hari' => 'Kam', 'web' => 12, 'chatbot' => 4],
        ['hari' => 'Jum', 'web' => 16, 'chatbot' => 8],
        ['hari' => 'Sab', 'web' => 20, 'chatbot' => 9],
        ['hari' => 'Min', 'web' => 9,  'chatbot' => 4],
        ['hari' => 'Sen', 'web' => 14, 'chatbot' => 6],
        ['hari' => 'Sel', 'web' => 12, 'chatbot' => 6],
    ];
    $maks = max(array_map(fn ($g) => $g['web'] + $g['chatbot'], $grafik));

    $pesananMasuk = [
        ['id' => 'AM-241020-0187', 'pelanggan' => 'Ainun Rara', 'sumber' => 'Web + Cetak',     'total' => 80600, 'status' => 'Diproses',            'waktu' => '00:42'],
        ['id' => 'AM-241020-0186', 'pelanggan' => 'Dimas P.',   'sumber' => 'Chatbot',         'total' => 23500, 'status' => 'Menunggu Verifikasi', 'waktu' => '00:31'],
        ['id' => 'AM-241019-0185', 'pelanggan' => 'Siti N.',    'sumber' => 'Web',             'total' => 52000, 'status' => 'Siap Diambil',        'waktu' => 'Kemarin'],
        ['id' => 'AM-241019-0184', 'pelanggan' => 'Rizky A.',   'sumber' => 'Chatbot + Cetak', 'total' => 31000, 'status' => 'Menunggu Verifikasi', 'waktu' => 'Kemarin'],
        ['id' => 'AM-241019-0183', 'pelanggan' => 'Laila F.',   'sumber' => 'Web',             'total' => 14000, 'status' => 'Diproses',            'waktu' => 'Kemarin'],
    ];

    // Untuk demo "Cek Order ID"
    $dataCek = [
        'AM-241018-0163' => ['status' => 'Siap Diambil', 'info' => 'Ainun Rara · Cetak 40 hal · Lunas Rp12.000'],
        'AM-241019-0185' => ['status' => 'Siap Diambil', 'info' => 'Siti N. · 3 produk · Lunas Rp52.000'],
        'AM-241020-0187' => ['status' => 'Diproses',     'info' => 'Ainun Rara · 3 produk + cetak · Lunas Rp80.600'],
    ];
@endphp

@section('content')
<div class="space-y-6">

    {{-- ================= STATISTIK ================= --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($statistik as $s)
            <div class="card p-5">
                <p class="text-sm font-medium text-gray-600">{{ $s['label'] }}</p>
                <p class="mt-1 font-heading text-3xl font-bold {{ $s['warna'] }}">{{ $s['nilai'] }}</p>
                <p class="mt-2 text-xs text-gray-500">{{ $s['ket'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[3fr_2fr]">

        {{-- ================= GRAFIK 7 HARI ================= --}}
        <div class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="heading text-lg">Pesanan 7 hari terakhir</h2>
                <div class="flex gap-4 text-xs text-gray-600">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-navy"></span>Web</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-[#c98a8a]"></span>Chatbot</span>
                </div>
            </div>

            {{-- Grafik batang bertumpuk (HTML + Tailwind, tanpa library) --}}
            <div class="mt-6 flex h-56 items-end gap-3">
                @foreach ($grafik as $g)
                    @php $jumlah = $g['web'] + $g['chatbot']; @endphp
                    <div class="group flex h-full flex-1 flex-col items-center justify-end">
                        <span class="mb-1 text-xs text-gray-500">{{ $jumlah }}</span>
                        <div class="flex w-full flex-col gap-0.5" style="height: {{ round($jumlah / $maks * 80) }}%"
                             title="Web {{ $g['web'] }} · Chatbot {{ $g['chatbot'] }}">
                            <div class="rounded-t-sm bg-[#c98a8a] transition group-hover:opacity-80" style="flex: {{ $g['chatbot'] }}"></div>
                            <div class="bg-navy transition group-hover:opacity-80" style="flex: {{ $g['web'] }}"></div>
                        </div>
                        <span class="mt-2 text-xs text-gray-500">{{ $g['hari'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ================= CEK ORDER ID ================= --}}
        <div class="card p-6">
            <h2 class="heading text-lg">Cek Order ID (pick-up)</h2>
            <p class="mt-1 text-sm text-gray-500">Ketik atau scan Order ID dari nota pelanggan.</p>

            <form id="form-cek" class="mt-4 flex gap-2">
                <input id="input-cek" type="text" value="AM-241018-0163" placeholder="AM-XXXXXX-XXXX"
                       class="input font-semibold uppercase tracking-wide">
                <button type="submit" class="btn-navy px-5">Cek</button>
            </form>

            <div id="hasil-cek" class="mt-4"></div>
        </div>
    </div>

    {{-- ================= PESANAN MASUK ================= --}}
    <div class="card p-6">
        <div class="flex items-center justify-between">
            <h2 class="heading flex items-center gap-2 text-lg">
                Pesanan masuk <span class="flex items-center gap-1 text-xs font-semibold text-success"><span class="h-2 w-2 animate-pulse rounded-full bg-success"></span>live</span>
            </h2>
            <a href="{{ route('admin.pesanan') }}" class="text-sm font-semibold text-brand underline">Semua pesanan →</a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead>
                    <tr class="border-b border-line text-left text-xs font-bold tracking-wider text-gray-500">
                        <th class="px-2 py-3">ORDER ID</th>
                        <th class="px-2 py-3">PELANGGAN</th>
                        <th class="px-2 py-3">SUMBER</th>
                        <th class="px-2 py-3">TOTAL</th>
                        <th class="px-2 py-3">STATUS</th>
                        <th class="px-2 py-3">WAKTU</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pesananMasuk as $p)
                        <tr class="cursor-pointer border-b border-line last:border-0 hover:bg-cream"
                            onclick="location.href='{{ route('admin.pesanan') }}'">
                            <td class="px-2 py-3.5 font-bold text-navy">{{ $p['id'] }}</td>
                            <td class="px-2 py-3.5">{{ $p['pelanggan'] }}</td>
                            <td class="px-2 py-3.5">{{ $p['sumber'] }}</td>
                            <td class="px-2 py-3.5 font-semibold">Rp{{ number_format($p['total'], 0, ',', '.') }}</td>
                            <td class="px-2 py-3.5"><x-badge :status="$p['status']" /></td>
                            <td class="px-2 py-3.5 text-gray-500">{{ $p['waktu'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const DATA_CEK = @json($dataCek);
    const hasil = document.getElementById('hasil-cek');

    function cekOrder() {
        const id = document.getElementById('input-cek').value.trim().toUpperCase();
        const data = DATA_CEK[id];

        if (!data) {
            hasil.innerHTML = `
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm">
                    <p class="font-bold text-brand">Tidak ditemukan</p>
                    <p class="text-gray-600">Order ID tidak valid atau belum terverifikasi.</p>
                </div>`;
            return;
        }

        const siap = data.status === 'Siap Diambil';
        hasil.innerHTML = `
            <div class="rounded-xl border p-4 text-sm ${siap ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50'}">
                <p class="font-bold ${siap ? 'text-success' : 'text-warning'}">Valid · ${data.status}</p>
                <p class="text-gray-700">${data.info}</p>
            </div>
            ${siap
                ? `<button type="button" onclick="selesaiDiambil('${id}')" class="btn-primary mt-4 w-full">Tandai Selesai Diambil</button>`
                : `<p class="mt-3 text-xs text-gray-500">Pesanan belum siap diambil.</p>`}`;
    }

    function selesaiDiambil(id) {
        DATA_CEK[id].status = 'Selesai';
        hasil.innerHTML = `
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
                <p class="font-bold text-gray-700">✓ ${id} selesai diambil</p>
                <p class="text-gray-500">Status pesanan pelanggan otomatis berubah menjadi Selesai.</p>
            </div>`;
        toast('Pesanan ' + id + ' selesai');
    }

    document.getElementById('form-cek').addEventListener('submit', e => { e.preventDefault(); cekOrder(); });
    cekOrder();
</script>
@endsection

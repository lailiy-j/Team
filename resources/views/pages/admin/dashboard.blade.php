@extends('layouts.admin')

@section('title', 'Dashboard')

@section('header-right')
    <div class="flex items-center gap-4">
        <span class="hidden text-sm text-gray-500 sm:inline">{{ $tanggal }}</span>
        <button type="button" class="relative grid h-11 w-11 place-items-center rounded-lg border border-line hover:bg-cream" aria-label="Notifikasi">
            <svg class="h-5 w-5 text-navy" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0"/></svg>
            <span class="absolute right-2.5 top-2.5 h-2 w-2 rounded-full bg-brand"></span>
        </button>
        <div class="flex items-center gap-2">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-cream-dark text-sm font-bold text-brand">{{ $admin['inisial'] }}</span>
            <span class="text-sm font-semibold">{{ $admin['nama'] }}</span>
        </div>
    </div>
@endsection

{{-- Data dari Admin\DashboardController@index: $statistik, $grafik, $pesananMasuk, $tanggal, $admin --}}
@php
    // Tinggi batang grafik relatif terhadap hari tersibuk (minimal 1 supaya tidak bagi nol)
    $maks = max(1, ...array_map(fn ($g) => $g['web'] + $g['chatbot'], $grafik));
@endphp

@section('content')
<div class="space-y-6">

    {{-- ================= REKAP BULANAN (EXCEL) ================= --}}
    <form method="GET" action="{{ route('admin.rekap') }}" class="card flex flex-wrap items-end justify-between gap-4 p-5">
        <div>
            <h2 class="heading text-lg">Rekap bulanan</h2>
            <p class="text-sm text-gray-500">Unduh rekap pesanan, pendapatan, produk terjual, dan cetak dalam satu file Excel.</p>
            @error('bulan')
                <p class="mt-1 text-sm text-brand">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="label text-xs" for="bulan-rekap">Bulan</label>
                <input type="month" id="bulan-rekap" name="bulan" class="input"
                       value="{{ now(\App\Services\RekapBulanan::ZONA)->format('Y-m') }}"
                       max="{{ now(\App\Services\RekapBulanan::ZONA)->format('Y-m') }}" required>
            </div>
            <button type="submit" class="btn-primary">⬇ Unduh Excel</button>
        </div>
    </form>

    {{-- ================= STATISTIK ================= --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($statistik as $s)
            <div class="card p-5">
                <p class="text-sm font-medium text-gray-600">{{ $s['label'] }}</p>
                <p id="stat-{{ $loop->index }}-nilai" class="mt-1 font-heading text-3xl font-bold {{ $s['warna'] }}">{{ $s['nilai'] }}</p>
                <p id="stat-{{ $loop->index }}-ket" class="mt-2 text-xs text-gray-500">{{ $s['ket'] }}</p>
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
                <input id="input-cek" type="text" placeholder="AM-XXXXXX-XXXX" autocomplete="off" required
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
                <tbody id="pesanan-masuk">
                    @if (! count($pesananMasuk))
                        <tr><td colspan="6" class="py-8 text-center text-gray-400">Belum ada pesanan masuk.</td></tr>
                    @endif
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
    const CSRF = @json(csrf_token());
    const URL_CEK = @json(route('admin.cek-order', '__KODE__'));
    const URL_STATUS = @json(route('admin.pesanan.status', '__ID__'));
    const hasil = document.getElementById('hasil-cek');
    const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    async function cekOrder() {
        const kode = document.getElementById('input-cek').value.trim().toUpperCase();
        if (!kode) return;

        const res = await fetch(URL_CEK.replace('__KODE__', encodeURIComponent(kode)), { headers: { 'Accept': 'application/json' } });
        const data = await res.json().catch(() => ({}));

        if (!res.ok || !data.ditemukan) {
            hasil.innerHTML = `
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm">
                    <p class="font-bold text-brand">Tidak ditemukan</p>
                    <p class="text-gray-600">Order ID tidak valid atau belum terverifikasi.</p>
                </div>`;
            return;
        }

        const siap = data.siap;
        hasil.innerHTML = `
            <div class="rounded-xl border p-4 text-sm ${siap ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50'}">
                <p class="font-bold ${siap ? 'text-success' : 'text-warning'}">Valid · ${esc(data.status)}</p>
                <p class="text-gray-700">${esc(data.info)}</p>
            </div>
            ${siap
                ? `<button type="button" onclick="selesaiDiambil(${data.id}, '${esc(data.kode)}', this)" class="btn-primary mt-4 w-full">Tandai Selesai Diambil</button>`
                : `<p class="mt-3 text-xs text-gray-500">${data.status === 'Selesai' ? 'Pesanan ini sudah diambil.' : 'Pesanan belum siap diambil.'}</p>`}`;
    }

    async function selesaiDiambil(id, kode, tombol) {
        tombol.disabled = true;
        const res = await fetch(URL_STATUS.replace('__ID__', id), {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ status: 'selesai' }),
        });

        if (!res.ok) {
            tombol.disabled = false;
            toast('Gagal menyimpan, coba lagi');
            return;
        }

        hasil.innerHTML = `
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
                <p class="font-bold text-gray-700">✓ ${kode} selesai diambil</p>
                <p class="text-gray-500">Status pesanan pelanggan otomatis berubah menjadi Selesai.</p>
            </div>`;
        toast('Pesanan ' + kode + ' selesai');
    }

    document.getElementById('form-cek').addEventListener('submit', e => { e.preventDefault(); cekOrder(); });

    // ---------- Live: statistik & pesanan masuk diperbarui tiap 20 detik (polling di layout admin) ----------
    window.ADMIN_LIVE_DASHBOARD = true;
    const URL_PESANAN = @json(route('admin.pesanan'));
    const warnaBadge = {
        'Diproses': 'bg-sky-100 text-navy', 'Siap Diambil': 'bg-green-100 text-success',
        'Menunggu Verifikasi': 'bg-amber-100 text-warning', 'Selesai': 'bg-gray-100 text-gray-700', 'Ditolak': 'bg-red-100 text-brand',
    };

    document.addEventListener('admin-live', e => {
        const { statistik, pesanan_masuk: masuk } = e.detail;
        if (!statistik) return;

        statistik.forEach((s, i) => {
            document.getElementById(`stat-${i}-nilai`).textContent = s.nilai;
            document.getElementById(`stat-${i}-ket`).textContent = s.ket;
        });

        document.getElementById('pesanan-masuk').innerHTML = masuk.length ? masuk.map(p => `
            <tr class="cursor-pointer border-b border-line last:border-0 hover:bg-cream" onclick="location.href='${URL_PESANAN}'">
                <td class="px-2 py-3.5 font-bold text-navy">${esc(p.id)}</td>
                <td class="px-2 py-3.5">${esc(p.pelanggan)}</td>
                <td class="px-2 py-3.5">${esc(p.sumber)}</td>
                <td class="px-2 py-3.5 font-semibold">${rupiah(p.total)}</td>
                <td class="px-2 py-3.5"><span class="inline-block rounded-full px-3 py-1 text-xs font-bold ${warnaBadge[p.status] ?? ''}">${esc(p.status)}</span></td>
                <td class="px-2 py-3.5 text-gray-500">${esc(p.waktu)}</td>
            </tr>`).join('')
            : '<tr><td colspan="6" class="py-8 text-center text-gray-400">Belum ada pesanan masuk.</td></tr>';
    });
</script>
@endsection

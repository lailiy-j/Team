@extends('layouts.admin')

@section('title', 'Kelola Pesanan')

@section('header-right')
    <div class="relative">
        <svg class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="cari" type="search" placeholder="Cari / scan Order ID..."
               class="w-72 rounded-lg border border-gray-200 bg-gray-100 py-2.5 pl-10 pr-4 text-sm outline-none focus:border-navy focus:bg-white">
    </div>
@endsection

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $pesanan = [
        ['id' => 'AM-241020-0187', 'nama' => 'Ainun Rara', 'hp' => '0812-xxxx-xxxx', 'sumber' => 'Web',     'total' => 80600, 'status' => 'Diproses',            'waktu' => '00:42',
         'items' => [['Pulpen Gel 0.5 mm × 2', 7000], ['Buku Tulis 58 Lembar × 3', 12000], ['Kertas HVS A4 × 1', 52000], ['Cetak 24 hal × 2', 9600]],
         'bukti' => 'bukti-qris-2010.jpg'],
        ['id' => 'AM-241020-0186', 'nama' => 'Dimas P.',   'hp' => '0813-xxxx-xxxx', 'sumber' => 'Chatbot', 'total' => 23500, 'status' => 'Menunggu Verifikasi', 'waktu' => '00:31',
         'items' => [['Pensil 2B Kayu × 3', 9000], ['Penghapus Putih Kecil × 2', 4000], ['Buku Tulis 38 Lembar × 3', 10500]],
         'bukti' => 'bukti-qris-2009.jpg'],
        ['id' => 'AM-241019-0185', 'nama' => 'Siti N.',    'hp' => '0857-xxxx-xxxx', 'sumber' => 'Web',     'total' => 52000, 'status' => 'Siap Diambil',        'waktu' => 'Kemarin',
         'items' => [['Kertas HVS A4 70gsm × 1', 52000]],
         'bukti' => 'bukti-qris-1908.jpg'],
        ['id' => 'AM-241019-0184', 'nama' => 'Rizky A.',   'hp' => '0821-xxxx-xxxx', 'sumber' => 'Chatbot', 'total' => 31000, 'status' => 'Menunggu Verifikasi', 'waktu' => 'Kemarin',
         'items' => [['Spidol Whiteboard × 1', 8000], ['Cetak 12 hal × 3', 7200], ['Map Plastik × 4', 15800]],
         'bukti' => 'bukti-qris-1907.jpg'],
        ['id' => 'AM-241019-0183', 'nama' => 'Laila F.',   'hp' => '0896-xxxx-xxxx', 'sumber' => 'Web',     'total' => 14000, 'status' => 'Diproses',            'waktu' => 'Kemarin',
         'items' => [['Stabilo Highlighter × 1', 7500], ['Penggaris Besi 30 cm × 1', 6500]],
         'bukti' => 'bukti-qris-1906.jpg'],
        ['id' => 'AM-241018-0163', 'nama' => 'Ainun Rara', 'hp' => '0812-xxxx-xxxx', 'sumber' => 'Web',     'total' => 12000, 'status' => 'Selesai',             'waktu' => '18 Okt',
         'items' => [['Cetak 40 hal × 1', 12000]],
         'bukti' => 'bukti-qris-1801.jpg'],
    ];

    $tab = ['Semua', 'Menunggu Verifikasi', 'Diproses', 'Siap Diambil', 'Selesai'];
@endphp

@section('content')

{{-- ================= TAB STATUS ================= --}}
<div id="tab" class="flex flex-wrap gap-2"></div>

<div class="mt-5 grid items-start gap-6 xl:grid-cols-[minmax(320px,2fr)_3fr]">

    {{-- ================= DAFTAR PESANAN ================= --}}
    <div id="daftar" class="card divide-y divide-line overflow-hidden p-2"></div>

    {{-- ================= DETAIL ================= --}}
    <div id="detail" class="card p-6"></div>
</div>

<script>
    const PESANAN = @json($pesanan);
    const TAB = @json($tab);

    let tabAktif = 'Semua';
    let idAktif = PESANAN[0].id;
    let kataCari = '';

    const warnaBadge = {
        'Diproses':            'bg-sky-100 text-navy',
        'Siap Diambil':        'bg-green-100 text-success',
        'Menunggu Verifikasi': 'bg-amber-100 text-warning',
        'Selesai':             'bg-gray-100 text-gray-700',
        'Ditolak':             'bg-red-100 text-brand',
    };
    const badge = s => `<span class="inline-block rounded-full px-3 py-1 text-xs font-bold ${warnaBadge[s] ?? ''}">${s}</span>`;

    // ---------- Tab ----------
    function renderTab() {
        const warnaTeks = { 'Menunggu Verifikasi': 'text-warning', 'Siap Diambil': 'text-success' };
        document.getElementById('tab').innerHTML = TAB.map(t => {
            const jumlah = t === 'Semua' ? PESANAN.length : PESANAN.filter(p => p.status === t).length;
            const aktif = t === tabAktif;
            return `<button type="button" onclick="pilihTab('${t}')"
                        class="rounded-full border px-5 py-2.5 text-sm font-semibold transition
                               ${aktif ? 'border-navy bg-navy text-white' : 'border-line bg-white hover:border-navy ' + (warnaTeks[t] ?? 'text-gray-800')}">
                        ${t} · ${jumlah}
                    </button>`;
        }).join('');
    }

    // ---------- Daftar kiri ----------
    function renderDaftar() {
        const data = PESANAN.filter(p => {
            const cocokTab = tabAktif === 'Semua' || p.status === tabAktif;
            const cocokCari = p.id.toLowerCase().includes(kataCari) || p.nama.toLowerCase().includes(kataCari);
            return cocokTab && cocokCari;
        });

        document.getElementById('daftar').innerHTML = data.length ? data.map(p => `
            <button type="button" onclick="pilihPesanan('${p.id}')"
                    class="block w-full rounded-xl border p-4 text-left transition
                           ${p.id === idAktif ? 'border-brand bg-red-50' : 'border-transparent hover:bg-cream'}">
                <div class="flex items-start justify-between gap-2">
                    <p class="font-heading text-base font-bold text-navy">${p.id}</p>
                    <span class="text-xs text-gray-500">${p.waktu}</span>
                </div>
                <p class="mt-0.5 text-sm text-gray-600">${p.nama} · ${p.sumber} · <b class="text-gray-900">${rupiah(p.total)}</b></p>
                <div class="mt-2">${badge(p.status)}</div>
            </button>`).join('')
            : `<p class="p-8 text-center text-sm text-gray-400">Tidak ada pesanan.</p>`;
    }

    // ---------- Detail kanan ----------
    function renderDetail() {
        const p = PESANAN.find(x => x.id === idAktif);
        if (!p) { document.getElementById('detail').innerHTML = ''; return; }

        const menunggu = p.status === 'Menunggu Verifikasi';
        const daftarItem = p.items.map(([nama, harga]) =>
            `<li class="flex justify-between gap-3"><span>${nama}</span><span>${rupiah(harga)}</span></li>`).join('');

        const tombolStatus = ['Diproses', 'Siap Diambil', 'Selesai'].map(s => `
            <button type="button" onclick="ubahStatus('${s}')" ${menunggu || p.status === 'Ditolak' ? 'disabled' : ''}
                    class="rounded-xl border py-3 font-semibold transition disabled:cursor-not-allowed disabled:opacity-40
                           ${p.status === s ? 'border-navy bg-navy text-white' : 'border-line bg-white text-navy hover:border-navy'}">
                ${s}
            </button>`).join('');

        document.getElementById('detail').innerHTML = `
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold tracking-widest text-gray-500">ORDER ID</p>
                    <p class="font-heading text-3xl font-extrabold text-brand">${p.id}</p>
                    <p class="mt-1 text-sm text-gray-600">${p.nama} · ${p.hp} · via ${p.sumber}</p>
                </div>
                ${badge(p.status)}
            </div>

            <div class="mt-6 grid gap-6 md:grid-cols-2">
                <div>
                    <p class="font-semibold text-navy">Item pesanan</p>
                    <ul class="mt-2 space-y-1.5 text-sm">${daftarItem}</ul>
                    <div class="mt-3 flex justify-between border-t border-line pt-3 text-sm">
                        <b>Total</b><b class="text-brand">${rupiah(p.total)}</b>
                    </div>
                </div>
                <div>
                    <p class="font-semibold text-navy">Bukti pembayaran QRIS</p>
                    {{-- Nanti diganti <img src="URL bukti dari storage"> --}}
                    <div class="mt-2 grid h-44 place-items-center rounded-xl bg-[#ebe4d6] text-sm text-gray-500">[${p.bukti}]</div>
                    <p class="mt-2 text-xs text-gray-500">QRIS Toko · cocokkan nominal ${rupiah(p.total)}</p>
                </div>
            </div>

            ${menunggu ? `
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-warning"><b>Verifikasi pembayaran</b> — cocokkan nominal &amp; waktu transfer.</p>
                    <button type="button" onclick="tolak()" class="rounded-lg border border-brand bg-white px-5 py-2 font-semibold text-brand hover:bg-red-50">Tolak</button>
                </div>
                <button type="button" onclick="verifikasi()" class="mt-4 rounded-lg bg-success px-5 py-3 font-semibold text-white hover:opacity-90">
                    Verifikasi &amp; Terbitkan Order ID
                </button>
            </div>` : ''}

            <p class="mt-6 font-semibold text-navy">Ubah status pesanan</p>
            <div class="mt-2 grid grid-cols-3 gap-3">${tombolStatus}</div>
            <p class="mt-2 text-xs text-gray-500">
                ${menunggu ? 'Verifikasi pembayaran dulu sebelum mengubah status.' : 'Pelanggan otomatis melihat perubahan status di dashboard mereka.'}
            </p>`;
    }

    function renderSemua() { renderTab(); renderDaftar(); renderDetail(); }

    // ---------- Aksi ----------
    function pilihTab(t) {
        tabAktif = t;
        const pertama = PESANAN.find(p => t === 'Semua' || p.status === t);
        if (pertama) idAktif = pertama.id;
        renderSemua();
    }

    function pilihPesanan(id) { idAktif = id; renderSemua(); }

    function ubahStatus(s) {
        PESANAN.find(p => p.id === idAktif).status = s;
        toast(idAktif + ' → ' + s);
        renderSemua();
    }

    function verifikasi() {
        PESANAN.find(p => p.id === idAktif).status = 'Diproses';
        toast('Pembayaran terverifikasi · Order ID terbit');
        renderSemua();
    }

    function tolak() {
        if (!confirm('Tolak bukti pembayaran ' + idAktif + '?')) return;
        PESANAN.find(p => p.id === idAktif).status = 'Ditolak';
        toast('Bukti pembayaran ditolak');
        renderSemua();
    }

    document.getElementById('cari').addEventListener('input', e => {
        kataCari = e.target.value.trim().toLowerCase();
        renderDaftar();
    });

    renderSemua();
</script>
@endsection

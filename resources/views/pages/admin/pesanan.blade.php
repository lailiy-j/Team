@extends('layouts.admin')

@section('title', 'Kelola Pesanan')

@section('header-right')
    {{-- Cari di server (Enter): Order ID, nama, atau nomor WhatsApp. Tab aktif ikut terbawa. --}}
    <form method="GET" action="{{ route('admin.pesanan') }}" class="relative">
        @if ($tabAktif)
            <input type="hidden" name="status" value="{{ $tabAktif }}">
        @endif
        <svg class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="cari" name="cari" value="{{ $cari }}" type="search" placeholder="Cari / scan Order ID lalu Enter..."
               class="w-72 rounded-lg border border-gray-200 bg-gray-100 py-2.5 pl-10 pr-4 text-sm outline-none focus:border-navy focus:bg-white">
    </form>
@endsection

{{-- Data dari Admin\OrderController@index: $pesanan (halaman ini), $halaman (paginator), $tab, $jumlah, $tabAktif, $cari --}}

@section('content')

{{-- ================= TAB STATUS ================= --}}
<div id="tab" class="flex flex-wrap gap-2"></div>

@if ($cari !== '')
    <p class="mt-3 text-sm text-gray-600">
        Hasil pencarian “<b>{{ $cari }}</b>” ·
        <a href="{{ route('admin.pesanan', array_filter(['status' => $tabAktif])) }}" class="font-semibold text-brand underline">hapus pencarian</a>
    </p>
@endif

<div class="mt-5 grid items-start gap-6 xl:grid-cols-[minmax(320px,2fr)_3fr]">

    {{-- ================= DAFTAR PESANAN ================= --}}
    <div>
        <div id="daftar" class="card divide-y divide-line overflow-hidden p-2"></div>

        @if ($halaman->hasPages())
        <div class="mt-3 flex items-center justify-between text-sm text-gray-500">
            <span>{{ $halaman->firstItem() }}–{{ $halaman->lastItem() }} dari {{ $halaman->total() }} pesanan</span>
            <span class="flex items-center gap-2">
                @if ($halaman->onFirstPage())
                    <span class="grid h-8 w-8 place-items-center rounded-md border border-line opacity-40">‹</span>
                @else
                    <a href="{{ $halaman->previousPageUrl() }}" class="grid h-8 w-8 place-items-center rounded-md border border-line bg-white hover:border-navy">‹</a>
                @endif
                Halaman {{ $halaman->currentPage() }} dari {{ $halaman->lastPage() }}
                @if ($halaman->hasMorePages())
                    <a href="{{ $halaman->nextPageUrl() }}" class="grid h-8 w-8 place-items-center rounded-md border border-line bg-white hover:border-navy">›</a>
                @else
                    <span class="grid h-8 w-8 place-items-center rounded-md border border-line opacity-40">›</span>
                @endif
            </span>
        </div>
        @endif
    </div>

    {{-- ================= DETAIL ================= --}}
    <div id="detail" class="card p-6"></div>
</div>

<script>
    const PESANAN = @json($pesanan);
    const TAB = @json($tab);           // { '': 'Semua', menunggu_verifikasi: 'Menunggu Verifikasi', ... }
    let JUMLAH = @json($jumlah);       // jumlah per status, diperbarui oleh polling
    const TAB_AKTIF = @json($tabAktif);
    const CARI = @json($cari);
    const HALAMAN_PERTAMA = @json($halaman->onFirstPage());
    const URL_DAFTAR = @json(route('admin.pesanan'));
    const CSRF = @json(csrf_token());
    const URL_AKSI = {
        verifikasi: @json(route('admin.pesanan.verifikasi', '__ID__')),
        tolak:      @json(route('admin.pesanan.tolak', '__ID__')),
        status:     @json(route('admin.pesanan.status', '__ID__')),
    };
    // Nilai status yang dikirim ke server untuk tiap tombol
    const KUNCI_STATUS = { 'Diproses': 'diproses', 'Siap Diambil': 'siap_diambil', 'Selesai': 'selesai' };

    let idAktif = PESANAN[0]?.id ?? null;
    let sibuk = false;

    // Teks dari database di-escape sebelum dimasukkan ke HTML
    const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const judul = p => p.kode ?? 'Pesanan #' + p.id;

    const warnaBadge = {
        'Diproses':            'bg-sky-100 text-navy',
        'Siap Diambil':        'bg-green-100 text-success',
        'Menunggu Verifikasi': 'bg-amber-100 text-warning',
        'Selesai':             'bg-gray-100 text-gray-700',
        'Ditolak':             'bg-red-100 text-brand',
    };
    const badge = s => `<span class="inline-block rounded-full px-3 py-1 text-xs font-bold ${warnaBadge[s] ?? ''}">${s}</span>`;

    // ---------- Tab (link ke server, pencarian ikut terbawa) ----------
    function urlTab(kunci) {
        const q = new URLSearchParams();
        if (kunci) q.set('status', kunci);
        if (CARI) q.set('cari', CARI);
        return URL_DAFTAR + (q.toString() ? '?' + q : '');
    }

    function renderTab() {
        const warnaTeks = { menunggu_verifikasi: 'text-warning', siap_diambil: 'text-success' };
        document.getElementById('tab').innerHTML = Object.entries(TAB).map(([kunci, label]) => {
            const aktif = kunci === TAB_AKTIF;
            return `<a href="${urlTab(kunci)}"
                        class="rounded-full border px-5 py-2.5 text-sm font-semibold transition
                               ${aktif ? 'border-navy bg-navy text-white' : 'border-line bg-white hover:border-navy ' + (warnaTeks[kunci] ?? 'text-gray-800')}">
                        ${esc(label)} · ${JUMLAH[kunci] ?? 0}
                    </a>`;
        }).join('');
    }

    // ---------- Daftar kiri ----------
    function renderDaftar() {
        const data = PESANAN;

        document.getElementById('daftar').innerHTML = data.length ? data.map(p => `
            <button type="button" onclick="pilihPesanan(${p.id})"
                    class="block w-full rounded-xl border p-4 text-left transition
                           ${p.id === idAktif ? 'border-brand bg-red-50' : 'border-transparent hover:bg-cream'}">
                <div class="flex items-start justify-between gap-2">
                    <p class="font-heading text-base font-bold ${p.kode ? 'text-navy' : 'text-gray-400'}">${esc(judul(p))}</p>
                    <span class="text-xs text-gray-500">${esc(p.waktu)}</span>
                </div>
                <p class="mt-0.5 text-sm text-gray-600">${esc(p.nama)} · ${esc(p.sumber)} · <b class="text-gray-900">${rupiah(p.total)}</b></p>
                <div class="mt-2">${badge(p.status)}</div>
            </button>`).join('')
            : `<p class="p-8 text-center text-sm text-gray-400">Tidak ada pesanan.</p>`;
    }

    // ---------- Detail kanan ----------
    function renderDetail() {
        const p = PESANAN.find(x => x.id === idAktif);
        if (!p) {
            document.getElementById('detail').innerHTML = `<p class="py-10 text-center text-sm text-gray-400">Belum ada pesanan masuk.</p>`;
            return;
        }

        const menunggu = p.status === 'Menunggu Verifikasi';
        const ditolak = p.status === 'Ditolak';
        const daftarItem = p.items.map(([nama, harga]) =>
            `<li class="flex justify-between gap-3"><span>${esc(nama)}</span><span>${rupiah(harga)}</span></li>`).join('');

        const fileCetak = p.cetak.map(c => `
            <li class="flex items-center justify-between gap-3 rounded-lg border border-line px-3 py-2">
                <span class="min-w-0"><b class="block truncate">${esc(c.nama)}</b><span class="text-xs text-gray-500">${esc(c.detail)}</span></span>
                <a href="${c.url}" class="shrink-0 font-semibold text-brand underline">Unduh</a>
            </li>`).join('');

        const tombolStatus = ['Diproses', 'Siap Diambil', 'Selesai'].map(s => `
            <button type="button" onclick="ubahStatus('${s}')" ${menunggu || ditolak ? 'disabled' : ''}
                    class="rounded-xl border py-3 font-semibold transition disabled:cursor-not-allowed disabled:opacity-40
                           ${p.status === s ? 'border-navy bg-navy text-white' : 'border-line bg-white text-navy hover:border-navy'}">
                ${s}
            </button>`).join('');

        document.getElementById('detail').innerHTML = `
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold tracking-widest text-gray-500">ORDER ID</p>
                    <p class="font-heading text-3xl font-extrabold ${p.kode ? 'text-brand' : 'text-gray-300'}">${esc(p.kode ?? 'Belum terbit')}</p>
                    <p class="mt-1 text-sm text-gray-600">${esc(p.nama)} · ${esc(p.hp)} · via ${esc(p.sumber)}</p>
                    ${p.email ? `<p class="mt-1 text-xs text-gray-500">${esc(p.email)}
                        ${p.email_terverifikasi
                            ? '<span class="ml-1 rounded-full bg-green-100 px-2 py-0.5 font-bold text-success">✓ Terverifikasi</span>'
                            : '<span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 font-bold text-warning">⚠ Belum diverifikasi</span>'}</p>` : ''}
                    ${p.catatan ? `<p class="mt-1 text-sm text-gray-600">Catatan: “${esc(p.catatan)}”</p>` : ''}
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
                    ${fileCetak ? `<p class="mt-5 font-semibold text-navy">File cetak</p><ul class="mt-2 space-y-2 text-sm">${fileCetak}</ul>` : ''}
                </div>
                <div>
                    <p class="font-semibold text-navy">Bukti pembayaran QRIS</p>
                    <a href="${p.bukti}" target="_blank" title="Buka ukuran penuh">
                        <img src="${p.bukti}" alt="Bukti pembayaran" class="mt-2 max-h-64 w-full rounded-xl bg-[#ebe4d6] object-contain">
                    </a>
                    <p class="mt-2 text-xs text-gray-500">QRIS Toko · cocokkan nominal ${rupiah(p.total)}</p>
                </div>
            </div>

            ${ditolak ? `
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-brand">
                <b>Ditolak:</b> ${esc(p.alasan)}
            </div>` : ''}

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
                ${menunggu ? 'Verifikasi pembayaran dulu sebelum mengubah status.' : (ditolak ? 'Pesanan ditolak tidak bisa diubah statusnya.' : 'Pelanggan otomatis melihat perubahan status di dashboard mereka.')}
            </p>
            <a href="${p.nota}" target="_blank" class="mt-4 inline-block text-sm font-semibold text-brand underline">Lihat nota pelanggan</a>`;
    }

    function renderSemua() { renderTab(); renderDaftar(); renderDetail(); }

    // ---------- Kirim aksi ke server ----------
    async function kirim(aksi, method, body) {
        if (sibuk) return null;
        sibuk = true;
        try {
            const res = await fetch(URL_AKSI[aksi].replace('__ID__', idAktif), {
                method,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify(body ?? {}),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                toast(data.pesan ?? data.message ?? 'Gagal, coba lagi');
                return null;
            }
            // Ganti data pesanan dengan versi terbaru dari server
            Object.assign(PESANAN.find(p => p.id === idAktif), data.pesanan);
            toast(data.pesan);
            renderSemua();
            setTimeout(ambilTerbaru, 0); // angka di tab ikut diperbarui
            return data;
        } catch (e) {
            toast('Koneksi gagal, coba lagi');
            return null;
        } finally {
            sibuk = false;
        }
    }

    // ---------- Aksi ----------
    function pilihPesanan(id) { idAktif = id; renderSemua(); }

    function ubahStatus(s) {
        kirim('status', 'PATCH', { status: KUNCI_STATUS[s] });
    }

    function verifikasi() {
        kirim('verifikasi', 'POST');
    }

    function tolak() {
        const alasan = prompt('Alasan menolak bukti pembayaran (dilihat pelanggan):', 'Nominal transfer tidak sesuai');
        if (alasan === null) return;
        if (!alasan.trim()) return toast('Alasan wajib diisi');
        kirim('tolak', 'POST', { alasan: alasan.trim() });
    }

    // ---------- Live: ambil pesanan baru / yang berubah tiap 20 detik ----------
    const URL_TERBARU = @json(route('admin.pesanan.terbaru'));
    let sejak = @json(now()->toIso8601String());

    async function ambilTerbaru() {
        if (document.hidden || sibuk) return;
        try {
            const q = new URLSearchParams({ sejak });
            if (CARI) q.set('cari', CARI);
            const res = await fetch(URL_TERBARU + '?' + q, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            sejak = data.sejak;
            JUMLAH = data.jumlah ?? JUMLAH;

            let baru = 0;
            // Data dari server urut terbaru dulu; dibalik supaya yang paling baru berakhir paling atas
            [...data.pesanan].reverse().forEach(p => {
                const lama = PESANAN.find(x => x.id === p.id);
                if (lama) { Object.assign(lama, p); return; }
                // Pesanan baru hanya disisipkan di halaman 1 tanpa pencarian, dan kalau cocok dengan tab aktif
                if (HALAMAN_PERTAMA && !CARI && (!TAB_AKTIF || p.kunci === TAB_AKTIF)) { PESANAN.unshift(p); baru++; }
            });
            if (idAktif === null && PESANAN.length) idAktif = PESANAN[0].id;

            renderSemua();
            if (baru) toast(baru + ' pesanan baru masuk');
        } catch (e) { /* koneksi putus sementara */ }
    }
    setInterval(ambilTerbaru, 20000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) ambilTerbaru(); });

    renderSemua();
</script>
@endsection

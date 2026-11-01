{{-- Chatbot layar penuh: area chat di kiri + aside navy di kanan (tanpa navbar & footer) --}}
@php
    // ===== Data dummy (nanti diganti data dari backend / AI) =====
    $riwayat = [
        ['judul' => 'Buku Tulis murah + cetak makalah', 'aktif' => true],
        ['judul' => 'Pensil warna untuk SD',            'aktif' => false],
        ['judul' => 'Best Seller alat tulis',           'aktif' => false],
    ];

    $saranCepat = ['Rekomendasi Termurah', 'Rekomendasi Premium', 'Best Seller'];

    $rekomendasi = [
        ['label' => 'Termurah',    'nama' => 'Buku Tulis 38 Lembar', 'harga' => 3000, 'gambar' => null],
        ['label' => 'Best Seller', 'nama' => 'Buku Tulis 58 Lembar', 'harga' => 4000, 'gambar' => 'images/produk/buku-tulis-58.jpeg'],
        ['label' => 'Murah',       'nama' => 'Buku Tulis Kotak 38',  'harga' => 4500, 'gambar' => null],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <x-head title="Tanya AI · Teman Abadi Makmur" />
</head>
<body class="bg-cream font-sans text-gray-800 antialiased">
<div class="flex h-screen overflow-hidden">

    {{-- ================= AREA CHAT ================= --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- Header --}}
        <header class="flex items-center gap-4 border-b border-line bg-white px-6 py-3">
            <a href="{{ route('beranda') }}" class="text-gray-500 hover:text-brand md:hidden" aria-label="Kembali">←</a>
            <span class="grid h-10 w-10 place-items-center rounded-full bg-cream-dark">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-7 w-7 object-contain">
            </span>
            <div class="leading-tight">
                <p class="font-semibold text-navy">Asisten Abadi Makmur</p>
                <p class="text-xs text-success">● Online</p>
            </div>
            <a href="{{ route('keranjang') }}" class="ml-2 rounded-lg border border-line px-3 py-1.5 text-sm font-medium hover:border-brand">
                Keranjang (<span id="jumlah-keranjang">4</span>)
            </a>
        </header>

        {{-- Isi percakapan --}}
        <main id="chat" class="flex-1 overflow-y-auto">
            <div id="pesan" class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6">

                {{-- AI: sapaan --}}
                <div class="flex gap-3">
                    <span class="avatar-ai">AI</span>
                    <div class="space-y-3">
                        <p class="bubble-ai">Halo! Aku asisten Abadi Makmur. Mau dibantu cari produk sesuai budget, atau kirim dokumen untuk dicetak?</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($saranCepat as $s)
                                <button type="button" class="chip" onclick="kirim('{{ $s }}')">{{ $s }}</button>
                            @endforeach
                            <button type="button" class="chip border-brand text-brand" onclick="kirim('Ajukan Cetak Dokumen')">Ajukan Cetak Dokumen</button>
                        </div>
                    </div>
                </div>

                {{-- User --}}
                <div class="flex justify-end"><p class="bubble-user">Buku tulis yang murah dong, buat anak SD</p></div>

                {{-- AI: rekomendasi produk --}}
                <div class="flex gap-3">
                    <span class="avatar-ai">AI</span>
                    <div class="min-w-0 space-y-3">
                        <p class="bubble-ai">Ini 3 buku tulis <b>termurah</b> yang stoknya tersedia:</p>
                        <div class="flex gap-3 overflow-x-auto pb-1">
                            @foreach ($rekomendasi as $r)
                                <div class="w-40 shrink-0 overflow-hidden rounded-xl border border-line bg-white">
                                    <div class="relative h-24 bg-cream-dark">
                                        <span class="absolute left-2 top-2 rounded-full bg-navy px-2 py-0.5 text-[10px] font-bold text-white">{{ $r['label'] }}</span>
                                        @if ($r['gambar'])
                                            <img src="{{ asset($r['gambar']) }}" alt="" class="h-full w-full object-cover">
                                        @endif
                                    </div>
                                    <div class="p-3">
                                        <p class="text-sm font-semibold">{{ $r['nama'] }}</p>
                                        <p class="text-sm font-bold text-brand">Rp{{ number_format($r['harga'], 0, ',', '.') }}</p>
                                        <button type="button" onclick="tambahKeranjang(this, '{{ $r['nama'] }}')"
                                                class="mt-2 w-full rounded-md bg-brand py-1.5 text-xs font-semibold text-white hover:bg-brand-dark">
                                            + Keranjang
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- User --}}
                <div class="flex justify-end"><p class="bubble-user">Sekalian mau print makalah</p></div>

                {{-- AI: form cetak --}}
                <div class="flex gap-3">
                    <span class="avatar-ai">AI</span>
                    <form class="form-cetak w-full max-w-md space-y-3 rounded-2xl border border-line bg-white p-4" onsubmit="kirimCetak(event, this)">
                        <p class="text-sm">Siap! Isi form cetak berikut ya:</p>
                        <div class="flex items-center gap-3 rounded-xl border border-line bg-cream p-3">
                            <span class="grid h-9 w-9 place-items-center rounded-md bg-brand text-[10px] font-bold text-white">PDF</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">Makalah_Biologi.pdf</p>
                                <p class="text-[11px] text-gray-500">24 halaman · 1,2 MB</p>
                            </div>
                            <button type="button" onclick="document.getElementById('lampiran').click()" class="text-xs font-semibold text-brand">Ganti</button>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Jumlah salinan</label>
                                <input type="number" name="salinan" value="2" min="1" class="input py-2">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Halaman</label>
                                <input type="text" name="halaman" value="1-24" class="input py-2">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Catatan khusus</label>
                            <input type="text" name="catatan" value="Hitam-putih, tolong dijilid" class="input py-2">
                        </div>
                        <button type="submit" class="btn-primary w-full py-2.5 text-sm">Tambahkan ke Pesanan</button>
                    </form>
                </div>

                {{-- AI: konfirmasi --}}
                <div class="flex gap-3">
                    <span class="avatar-ai">AI</span>
                    <p class="bubble-ai border-green-200 bg-green-50 text-success">
                        Pengajuan cetak sudah masuk keranjang (estimasi Rp9.600). Lanjut bayar sekarang?<br>
                        <a href="{{ route('checkout') }}" class="font-bold underline">Checkout →</a>
                    </p>
                </div>
            </div>
        </main>

        {{-- Input pesan --}}
        <footer class="border-t border-line bg-white px-4 py-3">
            <form id="form-chat" class="mx-auto flex max-w-3xl items-center gap-2 rounded-xl border border-line px-3 py-2 focus-within:border-navy">
                <input type="file" id="lampiran" accept=".pdf,.docx,.jpg,.jpeg,.png" class="hidden">
                <button type="button" onclick="document.getElementById('lampiran').click()" class="text-gray-500 hover:text-brand" aria-label="Lampirkan file">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="m21 12-8.5 8.5a5 5 0 0 1-7-7L14 5a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 8"/></svg>
                </button>
                <input id="input-chat" type="text" autocomplete="off"
                       placeholder='Tulis pesan... contoh: "pensil warna best seller"'
                       class="flex-1 bg-transparent py-2 text-sm outline-none">
                <button type="submit" class="grid h-10 w-10 place-items-center rounded-lg bg-brand text-white hover:bg-brand-dark" aria-label="Kirim">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/></svg>
                </button>
            </form>
        </footer>
    </div>

    {{-- ================= ASIDE ================= --}}
    <aside class="hidden w-64 shrink-0 flex-col bg-navy p-4 text-white md:flex">
        <a href="{{ route('beranda') }}" class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-lg bg-white">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-7 w-7 object-contain">
            </span>
            <span class="font-heading text-sm font-bold leading-tight">TEMAN ABADI<br>MAKMUR</span>
        </a>

        <button type="button" onclick="chatBaru()" class="btn-primary mt-6 w-full text-sm">＋ CHAT BARU</button>

        <p class="mt-6 text-xs font-bold tracking-widest text-white/60">RIWAYAT</p>
        <nav class="mt-2 space-y-1 text-xs">
            @foreach ($riwayat as $r)
                <a href="#" class="block rounded-lg px-3 py-2 {{ $r['aktif'] ? 'bg-white/15 font-semibold' : 'text-white/75 hover:bg-white/10' }}">
                    {{ $r['judul'] }}
                </a>
            @endforeach
        </nav>

        <p class="mt-auto rounded-lg bg-white/10 p-3 text-[11px] text-white/75">
            Asisten ini hanya membantu soal produk, pemesanan, dan layanan cetak di Abadi Makmur.
        </p>
        <a href="{{ route('beranda') }}" class="mt-4 px-1 text-sm font-medium text-white/85 hover:text-white">Kembali ke Toko</a>
    </aside>
</div>

{{-- Toast kecil --}}
<div id="toast" class="pointer-events-none fixed bottom-24 left-1/2 -translate-x-1/2 rounded-full bg-navy px-4 py-2 text-sm text-white opacity-0 transition"></div>

<script>
    const chat = document.getElementById('chat');
    const daftarPesan = document.getElementById('pesan');

    // ---------- Pembuat bubble ----------
    function escapeHtml(teks) {
        const d = document.createElement('div');
        d.textContent = teks;
        return d.innerHTML;
    }

    function bubbleUser(teks) {
        daftarPesan.insertAdjacentHTML('beforeend',
            `<div class="flex justify-end"><p class="bubble-user">${escapeHtml(teks)}</p></div>`);
        turunKeBawah();
    }

    function bubbleAI(html) {
        daftarPesan.insertAdjacentHTML('beforeend',
            `<div class="flex gap-3"><span class="avatar-ai">AI</span><p class="bubble-ai">${html}</p></div>`);
        turunKeBawah();
    }

    function sedangMengetik() {
        daftarPesan.insertAdjacentHTML('beforeend',
            `<div id="mengetik" class="flex gap-3"><span class="avatar-ai">AI</span>
                <p class="bubble-ai text-gray-400">sedang mengetik<span class="animate-pulse">…</span></p></div>`);
        turunKeBawah();
    }

    function turunKeBawah() {
        chat.scrollTo({ top: chat.scrollHeight, behavior: 'smooth' });
    }

    // ---------- Jawaban dummy (nanti diganti panggilan ke AI via BE) ----------
    function jawabanDummy(teks) {
        const t = teks.toLowerCase();
        if (t.includes('cetak') || t.includes('print'))
            return 'Bisa! Lampirkan file lewat ikon 📎 di bawah, atau isi lengkapnya di <a class="font-semibold text-brand underline" href="{{ route('cetak') }}">halaman Layanan Cetak</a>.';
        if (t.includes('murah'))
            return 'Produk termurah saat ini: <b>Penghapus Putih Kecil</b> (Rp2.000) dan <b>Pensil 2B Kayu</b> (Rp3.000).';
        if (t.includes('premium'))
            return 'Untuk kualitas premium, coba <b>Pensil Warna Isi 12</b> (Rp18.000) atau <b>Kertas HVS A4 70gsm</b> (Rp52.000).';
        if (t.includes('best'))
            return 'Best seller minggu ini: <b>Buku Tulis 58 Lembar</b>, <b>Pulpen Gel 0.5 Hitam</b>, dan <b>Kertas HVS A4</b>.';
        return 'Maaf, aku masih versi demo 🙏 Nanti jawabanku tersambung ke AI. Sementara itu, cek <a class="font-semibold text-brand underline" href="{{ route('katalog') }}">Katalog</a> ya!';
    }

    function kirim(teks) {
        teks = teks.trim();
        if (!teks) return;
        bubbleUser(teks);
        sedangMengetik();
        setTimeout(() => {
            document.getElementById('mengetik')?.remove();
            bubbleAI(jawabanDummy(teks));
        }, 900);
    }

    document.getElementById('form-chat').addEventListener('submit', e => {
        e.preventDefault();
        const input = document.getElementById('input-chat');
        kirim(input.value);
        input.value = '';
    });

    // ---------- Lampiran file ----------
    document.getElementById('lampiran').addEventListener('change', e => {
        const file = e.target.files[0];
        if (!file) return;
        bubbleUser('📎 ' + file.name);
        sedangMengetik();
        setTimeout(() => {
            document.getElementById('mengetik')?.remove();
            bubbleAI(`File <b>${escapeHtml(file.name)}</b> diterima. Mau dicetak berapa salinan, dan hitam-putih atau berwarna?`);
        }, 900);
        e.target.value = '';
    });

    // ---------- Keranjang ----------
    function toast(teks) {
        const el = document.getElementById('toast');
        el.textContent = teks;
        el.style.opacity = 1;
        setTimeout(() => el.style.opacity = 0, 1600);
    }

    function tambahKeranjang(tombol, nama) {
        const el = document.getElementById('jumlah-keranjang');
        el.textContent = parseInt(el.textContent) + 1;
        tombol.textContent = '✓ Ditambahkan';
        tombol.classList.replace('bg-brand', 'bg-success');
        toast(nama + ' masuk keranjang');
    }

    function kirimCetak(e, form) {
        e.preventDefault();
        const salinan = form.salinan.value;
        const halaman = form.halaman.value;
        form.querySelector('button[type="submit"]').disabled = true;
        form.querySelector('button[type="submit"]').textContent = '✓ Sudah ditambahkan';
        toast('Pengajuan cetak masuk keranjang');
        bubbleAI(`Oke! Cetak ${escapeHtml(halaman)} × ${escapeHtml(salinan)} salinan sudah masuk keranjang. <a class="font-bold text-brand underline" href="{{ route('checkout') }}">Checkout →</a>`);
    }

    // ---------- Chat baru ----------
    function chatBaru() {
        daftarPesan.innerHTML = '';
        bubbleAI('Halo! Aku asisten Abadi Makmur. Mau dibantu cari produk sesuai budget, atau kirim dokumen untuk dicetak?');
    }

    // Mulai dari bawah percakapan
    chat.scrollTop = chat.scrollHeight;
</script>
</body>
</html>

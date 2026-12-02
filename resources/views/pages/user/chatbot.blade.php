{{--
    Chatbot layar penuh: area chat di kiri + aside navy di kanan (tanpa navbar & footer).
    Isi percakapan diisi oleh resources/js/chatbot.js lewat endpoint /chatbot/* (SDD M-04).
--}}
@php
    $chatbotUrls = [
        'history'  => route('chatbot.history'),
        'message'  => route('chatbot.message'),
        'reset'    => route('chatbot.reset'),
        'lampiran' => route('chatbot.lampiran'),
        'open'     => url('/chatbot/sessions/__TOKEN__/open'),
        'cart_add' => url(config('chatbot.urls.cart_add')),
        'login'    => url(config('chatbot.urls.login')),
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-head title="Tanya AI · Teman Abadi Makmur" />
</head>
<body class="bg-cream font-sans text-gray-800 antialiased">
<div id="chatbot" class="flex h-screen overflow-hidden"
     data-urls='@json($chatbotUrls)'
     data-logged-in="{{ auth()->check() ? '1' : '0' }}">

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
                Keranjang <span id="jumlah-keranjang" class="font-bold text-brand">{{ auth()->user()?->jumlahKeranjang() ?: '' }}</span>
            </a>
        </header>

        {{-- Isi percakapan (diisi chatbot.js) --}}
        <main id="chat" class="flex-1 overflow-y-auto">
            <div id="pesan" class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6" aria-live="polite">
                <p class="text-center text-sm text-gray-400">Memuat percakapan…</p>
            </div>
        </main>

        {{-- Input pesan --}}
        <footer class="border-t border-line bg-white px-4 py-3">
            <form id="form-chat" class="mx-auto flex max-w-3xl items-center gap-2 rounded-xl border border-line px-3 py-2 focus-within:border-navy">
                <input type="file" id="lampiran" accept="{{ config('chatbot.print.accept') }}" class="hidden">
                <button type="button" onclick="document.getElementById('lampiran').click()" class="text-gray-500 hover:text-brand" aria-label="Lampirkan dokumen untuk dicetak">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="m21 12-8.5 8.5a5 5 0 0 1-7-7L14 5a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 8"/></svg>
                </button>
                <input id="input-chat" type="text" autocomplete="off" maxlength="{{ config('chatbot.max_message_length', 500) }}"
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

        <button type="button" id="chat-baru" class="btn-primary mt-6 w-full text-sm">＋ CHAT BARU</button>

        <p class="mt-6 text-xs font-bold tracking-widest text-white/60">RIWAYAT</p>
        <nav id="riwayat" class="mt-2 space-y-1 overflow-y-auto text-xs"></nav>

        <p class="mt-auto rounded-lg bg-white/10 p-3 text-[11px] text-white/75">
            Asisten ini hanya membantu soal produk, pemesanan, dan layanan cetak di Abadi Makmur.
        </p>
        <a href="{{ route('beranda') }}" class="mt-4 px-1 text-sm font-medium text-white/85 hover:text-white">Kembali ke Toko</a>
    </aside>
</div>

{{-- Notifikasi kecil --}}
<div id="toast" class="pointer-events-none fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-full bg-navy px-4 py-2 text-sm text-white opacity-0 transition"></div>
</body>
</html>

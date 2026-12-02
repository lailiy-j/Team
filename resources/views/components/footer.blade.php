<footer class="bg-navy text-white">
    <div class="mx-auto grid max-w-7xl gap-8 px-6 py-12 md:grid-cols-4">
        <div>
            <p class="font-heading font-bold">TEMAN ABADI MAKMUR</p>
            <p class="mt-2 text-sm text-white/70">Stationery &amp; Printing · Tasikmalaya. Belanja Praktis, Cetak Cepat, Tinggal Pick-Up!</p>
        </div>
        <div class="text-sm">
            <p class="mb-2 font-semibold">Belanja</p>
            <a href="{{ route('katalog') }}" class="block text-white/70 underline hover:text-white">Katalog</a>
            <a href="{{ route('cetak') }}" class="block text-white/70 underline hover:text-white">Layanan Cetak</a>
            <a href="{{ route('chatbot') }}" class="block text-white/70 underline hover:text-white">Tanya AI</a>
        </div>
        <div class="text-sm">
            <p class="mb-2 font-semibold">Akun</p>
            <a href="{{ route('akun') }}" class="block text-white/70 underline hover:text-white">Pesanan Saya</a>
            <a href="{{ route('keranjang') }}" class="block text-white/70 underline hover:text-white">Keranjang</a>
        </div>
        <div class="text-sm">
            <p class="mb-2 font-semibold">Pembayaran</p>
            <p class="text-white/70">QRIS Toko</p>
        </div>
    </div>
</footer>

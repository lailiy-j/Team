{{--
    Kartu produk — dipakai di Beranda, Katalog, dan Detail Produk.
    Pakai:
    <x-product-card nama="Pulpen Gel 0.5 Hitam" kategori="Alat Tulis" :harga="3500"
                    info="Terjual 280+" :bestSeller="true" />
--}}
@props([
    'nama',
    'harga',
    'kategori' => null,
    'info' => null,
    'gambar' => null,
    'bestSeller' => false,
    'slug' => 'pulpen-gel',
    'id' => null,
    'stok' => null, // diisi → tampil "Stok N" yang diperbarui live (komponen x-stok-live)
])

<div {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-xl border border-line bg-white transition hover:shadow-md']) }}>
    <a href="{{ route('produk.detail', $slug) }}" class="relative grid aspect-[4/3] place-items-center bg-cream-dark">
        @if ($bestSeller)
            <span class="absolute left-2 top-2 rounded-full bg-brand px-2 py-0.5 text-[10px] font-bold text-white">Best Seller</span>
        @endif

        @if ($gambar)
            <img src="{{ asset($gambar) }}" alt="{{ $nama }}" class="h-full w-full object-cover">
        @else
            {{-- Placeholder ikon gambar --}}
            <svg class="h-10 w-10 text-[#d9c3a0]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>
            </svg>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-3">
        @if ($kategori)
            <p class="text-[11px] text-gray-500">{{ $kategori }}</p>
        @endif
        <a href="{{ route('produk.detail', $slug) }}" class="text-sm font-semibold text-gray-900 group-hover:text-brand">{{ $nama }}</a>
        @if ($stok !== null || $info)
            <p class="mt-0.5 text-[11px] text-gray-400">
                @if ($stok !== null)
                    <span data-stok-id="{{ $id }}" data-stok-format="kartu" @class(['font-semibold text-brand' => $stok < 1])>{{ $stok > 0 ? 'Stok ' . $stok : 'Stok habis' }}</span>{{ $info ? ' · ' : '' }}
                @endif
                {{ $info }}
            </p>
        @endif

        <div class="mt-auto flex items-center justify-between pt-3">
            <span class="font-bold text-brand">Rp{{ number_format($harga, 0, ',', '.') }}</span>
            {{-- Tambah 1 ke keranjang (tamu diarahkan ke login dulu) --}}
            <form method="POST" action="{{ route('keranjang.store') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $id }}">
                <button type="submit" aria-label="Tambah ke keranjang" data-stok-btn="{{ $id }}" @disabled($stok !== null && $stok < 1)
                        class="grid h-8 w-8 place-items-center rounded-md bg-brand text-lg text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-40">+</button>
            </form>
        </div>
    </div>
</div>

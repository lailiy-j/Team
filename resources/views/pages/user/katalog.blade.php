@extends('layouts.user')

@section('title', 'Katalog Produk · Teman Abadi Makmur')
@section('navbar-search', true)

{{-- Data dari ProductController@index: $produk (paginator), $kategori, $urutan, $urutAktif --}}

@section('content')

{{-- ================= HEADER ================= --}}
<section class="bg-cream-dark">
    <div class="mx-auto max-w-7xl px-6 py-8">
        <p class="text-xs text-gray-500">
            <a href="{{ route('beranda') }}" class="text-brand underline">Beranda</a> / Katalog
        </p>
        <h1 class="heading mt-2 text-3xl">Katalog Produk</h1>
        <p class="mt-1 text-sm text-gray-600">Alat tulis &amp; perlengkapan sekolah — semua bisa diambil langsung di toko.</p>
    </div>
</section>

<div class="mx-auto grid max-w-7xl gap-8 px-6 py-8 lg:grid-cols-[240px_1fr]">

    {{-- ================= SIDEBAR FILTER ================= --}}
    <aside>
        <form action="{{ route('katalog') }}" method="GET" class="card sticky top-24 space-y-5 p-5 text-sm">
            {{-- Pertahankan pencarian & urutan saat filter diterapkan --}}
            @if (request('cari'))
                <input type="hidden" name="cari" value="{{ request('cari') }}">
            @endif
            <input type="hidden" name="urut" value="{{ $urutAktif }}">

            <div>
                <p class="mb-3 font-semibold text-navy">Kategori</p>
                <div class="space-y-2.5">
                    @foreach ($kategori as $k)
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="checkbox" name="kategori[]" value="{{ $k['nama'] }}" class="h-4 w-4 accent-brand" @checked($k['cek'])>
                            <span class="flex-1">{{ $k['nama'] }}</span>
                            <span class="text-xs text-gray-400">{{ $k['jumlah'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-line pt-5">
                <p class="mb-3 font-semibold text-navy">Rentang harga</p>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-[11px] text-gray-500">Min</span>
                        <input type="number" name="harga_min" value="{{ request('harga_min') }}" min="0" placeholder="Rp0" class="w-full rounded-md border border-gray-200 px-2 py-1.5 text-sm">
                    </div>
                    <div>
                        <span class="text-[11px] text-gray-500">Maks</span>
                        <input type="number" name="harga_max" value="{{ request('harga_max') }}" min="0" placeholder="Rp100.000" class="w-full rounded-md border border-gray-200 px-2 py-1.5 text-sm">
                    </div>
                </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2 border-t border-line pt-5">
                <input type="checkbox" name="stok_tersedia" value="1" class="h-4 w-4 accent-brand" @checked(request('stok_tersedia'))>
                Hanya stok tersedia
            </label>

            <button type="submit" class="btn-primary w-full py-2.5 text-sm">Terapkan Filter</button>
        </form>
    </aside>

    {{-- ================= DAFTAR PRODUK ================= --}}
    <section>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500">
                Menampilkan <b class="text-gray-800">{{ $produk->count() }}</b> dari {{ $produk->total() }} produk
                @if (request('cari'))
                    untuk "<b class="text-gray-800">{{ request('cari') }}</b>"
                @endif
            </p>

            <div class="flex flex-wrap gap-2" id="urutan">
                @foreach ($urutan as $kunci => $label)
                    <a href="{{ request()->fullUrlWithQuery(['urut' => $kunci, 'page' => null]) }}"
                       class="rounded-full border px-4 py-1.5 text-xs font-medium transition
                              {{ $kunci === $urutAktif ? 'border-navy bg-navy text-white' : 'border-line bg-white hover:border-navy' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($produk->isEmpty())
            <div class="card p-10 text-center text-sm text-gray-500">
                Produk tidak ditemukan. Coba ubah filter atau kata kunci pencarian.
                <a href="{{ route('katalog') }}" class="mt-2 block font-semibold text-brand underline">Reset filter</a>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                @foreach ($produk as $p)
                    <x-product-card :nama="$p['nama']" :kategori="$p['kategori']" :harga="$p['harga']"
                                    :info="'Stok ' . $p['stok'] . ' · Terjual ' . $p['terjual']"
                                    :gambar="$p['gambar']" :bestSeller="$p['best']" :slug="$p['slug']" :id="$p['id']" />
                @endforeach
            </div>
        @endif

        {{-- Pagination --}}
        @if ($produk->hasPages())
            <nav class="mt-10 flex justify-center gap-2 text-sm">
                <a href="{{ $produk->previousPageUrl() ?? '#' }}"
                   class="grid h-9 w-9 place-items-center rounded-md border border-line bg-white {{ $produk->onFirstPage() ? 'pointer-events-none opacity-40' : 'hover:border-brand' }}">‹</a>

                @foreach ($produk->getUrlRange(1, $produk->lastPage()) as $halaman => $url)
                    <a href="{{ $url }}"
                       class="grid h-9 w-9 place-items-center rounded-md {{ $halaman === $produk->currentPage() ? 'bg-brand font-semibold text-white' : 'border border-line bg-white hover:border-brand' }}">{{ $halaman }}</a>
                @endforeach

                <a href="{{ $produk->nextPageUrl() ?? '#' }}"
                   class="grid h-9 w-9 place-items-center rounded-md border border-line bg-white {{ $produk->hasMorePages() ? 'hover:border-brand' : 'pointer-events-none opacity-40' }}">›</a>
            </nav>
        @endif
    </section>
</div>
@endsection

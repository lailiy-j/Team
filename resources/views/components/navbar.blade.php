{{-- Navbar halaman user. Pakai: <x-navbar /> atau <x-navbar :search="true" /> --}}
@props(['search' => false])

@php
    $menus = [
        ['label' => 'Beranda',       'route' => 'beranda', 'active' => 'beranda'],
        ['label' => 'Katalog',       'route' => 'katalog', 'active' => 'katalog*'],
        ['label' => 'Layanan Cetak', 'route' => 'cetak',   'active' => 'cetak'],
        ['label' => 'Tanya AI',      'route' => 'chatbot', 'active' => 'chatbot'],
    ];
@endphp

<header class="sticky top-0 z-40 border-b border-line bg-white">
    <div class="mx-auto flex max-w-7xl items-center gap-8 px-6 py-3">
        <x-logo />

        <nav class="hidden items-center gap-7 text-sm font-medium md:flex">
            @foreach ($menus as $menu)
                <a href="{{ route($menu['route']) }}"
                   class="{{ request()->routeIs($menu['active']) ? 'text-brand font-semibold' : 'text-gray-800 hover:text-brand' }}">
                    {{ $menu['label'] }}
                </a>
            @endforeach
        </nav>

        @if ($search)
            <form action="{{ route('katalog') }}" method="GET" class="hidden flex-1 lg:block">
                <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari pulpen, buku tulis, kertas HVS..."
                       class="w-full rounded-lg bg-gray-100 px-4 py-2 text-sm outline-none">
            </form>
        @else
            <div class="flex-1"></div>
        @endif

        <a href="{{ route('keranjang') }}" class="relative text-navy" aria-label="Keranjang">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
            @auth
                @php $jumlahKeranjang = auth()->user()->jumlahKeranjang(); @endphp
                @if ($jumlahKeranjang > 0)
                    <span class="absolute -right-2 -top-2 grid h-4 min-w-4 place-items-center rounded-full bg-brand px-1 text-[10px] font-bold text-white">{{ $jumlahKeranjang > 99 ? '99+' : $jumlahKeranjang }}</span>
                @endif
            @endauth
        </a>

        @auth
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('akun') }}" class="flex items-center gap-2 rounded-full bg-navy py-1.5 pl-1.5 pr-4 text-sm font-semibold text-white">
                <span class="grid h-7 w-7 place-items-center rounded-full bg-white text-xs text-navy">{{ auth()->user()->inisial }}</span>
                {{ auth()->user()->isAdmin() ? 'Admin' : 'Akun' }}
            </a>
        @else
            <a href="{{ route('login') }}" class="rounded-full bg-navy px-5 py-2 text-sm font-semibold text-white hover:bg-navy/90">Masuk</a>
        @endauth
    </div>
</header>

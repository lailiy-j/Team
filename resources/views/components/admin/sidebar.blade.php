@php
    // Badge: pesanan yang menunggu verifikasi & file cetak yang belum siap
    $badgePesanan = \App\Models\Order::where('status', \App\Models\Order::MENUNGGU)->count();
    $badgeCetak = \App\Models\PrintJob::diAntrian()
        ->whereIn('status_cetak', [\App\Models\PrintJob::BARU, \App\Models\PrintJob::DICETAK])
        ->count();

    $menus = [
        ['label' => 'Dashboard',      'route' => 'admin.dashboard', 'badge' => null,
         'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
        ['label' => 'Pesanan',        'route' => 'admin.pesanan',   'badge' => $badgePesanan ?: null,
         'icon' => '<path d="M6 2h12v20l-3-2-3 2-3-2-3 2z"/><path d="M9 7h6M9 11h6"/>'],
        ['label' => 'Pesanan Cetak',  'route' => 'admin.cetak',     'badge' => $badgeCetak ?: null,
         'icon' => '<path d="M6 9V2h12v7"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v8H6z"/>'],
        ['label' => 'Katalog Produk', 'route' => 'admin.produk',    'badge' => null,
         'icon' => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>'],
    ];
@endphp

<aside class="sticky top-0 flex h-screen w-64 shrink-0 flex-col bg-navy px-4 py-6 text-white">
    <div class="mb-8 flex items-center gap-3 px-2">
        <span class="grid h-11 w-11 place-items-center rounded-lg bg-white">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-8 w-8 object-contain">
        </span>
        <div>
            <p class="font-heading text-sm font-bold">ABADI MAKMUR</p>
            <p class="text-xs text-white/70">Admin</p>
        </div>
    </div>

    <nav class="flex flex-col gap-1">
        @foreach ($menus as $menu)
            <a href="{{ route($menu['route']) }}"
               class="flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium transition
                      {{ request()->routeIs($menu['route']) ? 'bg-brand' : 'hover:bg-white/10' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">{!! $menu['icon'] !!}</svg>
                <span class="flex-1">{{ $menu['label'] }}</span>
                @if ($menu['badge'])
                    <span class="grid h-5 min-w-5 place-items-center rounded-full bg-white px-1.5 text-xs font-bold text-brand">{{ $menu['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <form method="POST" action="{{ route('admin.logout') }}" class="mt-auto px-4">
        @csrf
        <button type="submit" class="text-sm font-medium text-white/80 hover:text-white">Keluar</button>
    </form>
</aside>

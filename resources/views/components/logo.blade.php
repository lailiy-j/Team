{{-- Logo + nama toko. Pakai: <x-logo /> atau <x-logo size="lg" /> --}}
@props(['size' => 'sm'])

<a href="{{ route('beranda') }}" {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <img src="{{ asset('images/logo.png') }}" alt="Logo Teman Abadi Makmur"
         class="{{ $size === 'lg' ? 'h-40 w-40' : 'h-10 w-10' }} object-contain">
    @if ($size === 'sm')
        <span class="font-heading text-sm font-extrabold leading-tight">
            <span class="text-navy">TEMAN</span> <span class="text-brand">ABADI</span><br>
            <span class="text-brand">MAKMUR</span>
        </span>
    @endif
</a>

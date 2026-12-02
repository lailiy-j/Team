{{-- Badge status pesanan. Pakai: <x-badge status="Diproses" /> --}}
@props(['status'])

@php
    $warna = match ($status) {
        'Diproses'             => 'bg-sky-100 text-navy',
        'Siap Diambil'         => 'bg-green-100 text-success',
        'Menunggu Verifikasi'  => 'bg-amber-100 text-warning',
        'Selesai'              => 'bg-gray-100 text-gray-700',
        'Ditolak'              => 'bg-red-100 text-brand',
        'Lunas'                => 'text-success',
        default                => 'bg-gray-100 text-gray-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block rounded-full px-3 py-1 text-xs font-bold $warna"]) }}>
    {{ $status }}
</span>

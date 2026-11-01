{{-- Header alur belanja (Keranjang → Checkout → Nota). Pakai: <x-checkout-steps :step="2" /> --}}
@props(['step' => 1])

@php
    $steps = [1 => 'Keranjang', 2 => 'Checkout & Bayar', 3 => 'Nota / Order ID'];
@endphp

<header class="border-b border-line bg-white print:hidden">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-3">
        <x-logo />
        <ol class="flex items-center gap-3 text-sm">
            @foreach ($steps as $no => $label)
                <li class="flex items-center gap-2 {{ $no === $step ? 'text-brand font-semibold' : 'text-gray-700' }}">
                    @if ($no < $step)
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-navy text-xs text-white">✓</span>
                    @elseif ($no === $step)
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-brand text-xs text-white">{{ $no }}</span>
                    @else
                        <span class="grid h-6 w-6 place-items-center rounded-full border border-gray-300 text-xs">{{ $no }}</span>
                    @endif
                    <span class="hidden sm:inline">{{ $label }}</span>
                </li>
                @if (! $loop->last)
                    <li class="h-px w-8 {{ $no < $step ? 'bg-navy' : 'bg-gray-300' }}"></li>
                @endif
            @endforeach
        </ol>
    </div>
</header>

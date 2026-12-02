{{--
    QR placeholder (gambar kotak-kotak acak, BUKAN QR asli).
    Nanti diganti dengan gambar QRIS asli toko / QR berisi Order ID.
    Pakai: <x-qr /> atau <x-qr class="h-40 w-40" color="#12364f" />
--}}
@props(['color' => '#1f1f1f'])

@php
    // Pola tetap 9x9 supaya tampilannya selalu sama
    $pola = [
        '111011100', '100011101', '101010101', '100000101',
        '011010110', '000100000', '101011010', '010101101', '011110101',
    ];
@endphp

<svg viewBox="0 0 9 9" {{ $attributes->merge(['class' => 'h-28 w-28']) }} shape-rendering="crispEdges" aria-label="QR code">
    @foreach ($pola as $y => $baris)
        @foreach (str_split($baris) as $x => $isi)
            @if ($isi === '1')
                <rect x="{{ $x + 0.08 }}" y="{{ $y + 0.08 }}" width="0.84" height="0.84" fill="{{ $color }}" />
            @endif
        @endforeach
    @endforeach
</svg>

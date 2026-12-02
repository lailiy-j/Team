{{-- Layout Keranjang / Pembayaran / Nota: header dengan langkah 1-2-3 --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="View::yieldContent('title', 'Checkout')" />
</head>
<body class="bg-cream font-sans text-gray-800 antialiased">
    <x-checkout-steps :step="(int) View::yieldContent('step', 1)" />

    <main class="mx-auto max-w-6xl px-6 py-8">
        @yield('content')
    </main>

    <x-flash />
    <x-stok-live />
</body>
</html>

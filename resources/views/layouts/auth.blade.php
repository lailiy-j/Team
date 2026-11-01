{{-- Layout Sign In / Sign Up / Forgot / Reset: form di kiri, logo besar di kanan --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="View::yieldContent('title', 'Masuk')" />
</head>
<body class="font-sans text-gray-800 antialiased">
    <div class="grid min-h-screen md:grid-cols-2">
        <div class="flex items-center justify-center bg-cream-dark px-6 py-12">
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl md:p-10">
                @yield('content')
            </div>
        </div>

        <div class="hidden flex-col items-center justify-center gap-4 bg-white px-6 text-center md:flex">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-56 w-56 object-contain">
            <p class="font-heading text-4xl font-extrabold leading-none">
                <span class="text-navy">TEMAN</span> <span class="text-brand">ABADI</span><br>
                <span class="text-brand">MAKMUR</span>
            </p>
            <p class="text-brand">Belanja Praktis, Cetak Cepat, Tinggal Pick-Up!</p>
        </div>
    </div>
</body>
</html>

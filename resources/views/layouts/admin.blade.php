{{-- Layout admin: sidebar navy di kiri, header putih, konten abu --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="View::yieldContent('title', 'Admin') . ' · Abadi Makmur'" />
    {{-- Fungsi bantu yang bisa dipakai semua halaman admin --}}
    <script>
        function toast(teks) {
            const el = document.getElementById('toast');
            el.textContent = teks;
            el.style.opacity = 1;
            clearTimeout(window.__toast);
            window.__toast = setTimeout(() => el.style.opacity = 0, 1800);
        }
        const rupiah = n => 'Rp' + Number(n).toLocaleString('id-ID');
    </script>
</head>
<body class="bg-[#f3f1ec] font-sans text-gray-800 antialiased">
    <div class="flex">
        <x-admin.sidebar />

        <div class="min-w-0 flex-1">
            <header class="flex flex-wrap items-center justify-between gap-4 border-b border-line bg-white px-8 py-5">
                <h1 class="heading text-2xl">@yield('title')</h1>
                <div>@yield('header-right')</div>
            </header>

            <main class="p-8">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Notifikasi kecil. Panggil dari halaman mana pun: toast('Pesan') --}}
    <div id="toast" class="pointer-events-none fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-full bg-navy px-5 py-2.5 text-sm font-medium text-white opacity-0 shadow-lg transition"></div>
</body>
</html>

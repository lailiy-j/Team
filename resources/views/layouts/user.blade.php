{{-- Layout halaman user: navbar + konten + footer --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="View::yieldContent('title', 'Teman Abadi Makmur')" />
</head>
<body class="bg-cream font-sans text-gray-800 antialiased">
    <x-navbar :search="View::hasSection('navbar-search')" />

    <main class="min-h-[70vh]">
        @yield('content')
    </main>

    @hasSection('no-footer')
    @else
        <x-footer />
    @endif

    <x-stok-live />

    {{-- Halaman akun punya toast sendiri --}}
    @unless (request()->routeIs('akun'))
        <x-flash />
    @endunless

    {{-- Tombol melayang "Tanya AI" --}}
    @unless (request()->routeIs('chatbot'))
        <a href="{{ route('chatbot') }}"
           class="fixed bottom-6 right-6 z-50 flex items-center gap-2 rounded-full bg-brand px-5 py-3 text-sm font-semibold text-white shadow-lg hover:bg-brand-dark">
            💬 Tanya AI
        </a>
    @endunless
</body>
</html>

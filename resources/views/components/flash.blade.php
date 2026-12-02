{{-- Notifikasi kecil dari server (session success / error). Dipasang di layout user & checkout. --}}
@php $pesan = session('success') ?? session('error'); @endphp

@if ($pesan)
    <div id="flash" role="status"
         class="fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-full px-5 py-2.5 text-sm font-medium text-white shadow-lg transition
                {{ session('error') && ! session('success') ? 'bg-brand' : 'bg-navy' }}">
        {{ $pesan }}
    </div>
    <script>setTimeout(() => { const el = document.getElementById('flash'); if (el) el.style.opacity = 0; }, 3000);</script>
@endif

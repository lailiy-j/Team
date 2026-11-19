@extends('layouts.checkout')

@section('title', 'Keranjang Belanja · Teman Abadi Makmur')
@section('step', '1')

{{-- Data dari CartController@index: $items (produk), $cetak (pesanan cetak) --}}

@section('content')
<a href="{{ route('katalog') }}" class="text-xs font-semibold text-brand">← Lanjut belanja</a>
<h1 class="heading mt-2 text-3xl">
    Keranjang Belanja <span class="font-sans text-base font-normal text-gray-500">(<span id="jumlah-item"></span> item)</span>
</h1>

<div class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_320px]">

    {{-- ================= DAFTAR ITEM ================= --}}
    <div class="space-y-4">
        @if ($items->isEmpty() && $cetak->isEmpty())
            <div class="card p-10 text-center text-sm text-gray-500">
                Keranjang masih kosong.
                <a href="{{ route('katalog') }}" class="mt-2 block font-semibold text-brand underline">Mulai belanja</a>
            </div>
        @endif

        @if ($items->isNotEmpty())
        <div class="card divide-y divide-line px-4" id="daftar-item">
            @foreach ($items as $item)
                <div class="item flex flex-wrap items-center gap-4 py-4" data-id="{{ $item['id'] }}" data-harga="{{ $item['harga'] }}" data-stok="{{ $item['stok'] }}" data-produk="{{ $item['product_id'] }}">
                    <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg bg-cream-dark">
                        @if (! empty($item['gambar']))
                            <img src="{{ asset($item['gambar']) }}" alt="" class="h-full w-full object-cover">
                        @endif
                    </div>

                    <div class="min-w-40 flex-1">
                        <p class="font-semibold text-gray-900">{{ $item['nama'] }}</p>
                        <p class="text-xs text-gray-500">{{ $item['varian'] }} · <span data-stok-id="{{ $item['product_id'] }}" data-stok-format="kartu">{{ $item['stok'] > 0 ? 'Stok ' . $item['stok'] : 'Stok habis' }}</span></p>
                        <p class="peringatan-stok text-xs font-semibold text-brand" @style(['display: none' => $item['qty'] <= $item['stok']])>
                            Stok tidak cukup untuk jumlah ini — kurangi jumlah sebelum checkout.
                        </p>
                        <p class="text-sm font-bold text-brand">Rp{{ number_format($item['harga'], 0, ',', '.') }}</p>
                    </div>

                    <div class="flex items-center overflow-hidden rounded-lg border border-line">
                        <button type="button" class="btn-kurang h-8 w-8 bg-gray-50 hover:bg-gray-100">−</button>
                        <input type="number" value="{{ $item['qty'] }}" min="1" max="{{ $item['stok'] }}" class="qty h-8 w-10 border-x border-line text-center text-sm outline-none">
                        <button type="button" class="btn-tambah h-8 w-8 bg-gray-50 hover:bg-gray-100">+</button>
                    </div>

                    <p class="subtotal w-24 text-right font-bold"></p>

                    <button type="button" class="btn-hapus text-gray-400 hover:text-brand" aria-label="Hapus">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                    </button>
                </div>
            @endforeach
        </div>
        @endif

        {{-- Item layanan cetak --}}
        @foreach ($cetak as $c)
            <div class="card flex flex-wrap items-center gap-4 p-4">
                <span class="grid h-11 w-11 place-items-center rounded-lg bg-navy text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v8H6z"/></svg>
                </span>
                <div class="min-w-40 flex-1">
                    <p class="font-semibold">Cetak Dokumen · {{ $c['file'] }}</p>
                    <p class="text-xs text-gray-500">{{ $c['detail'] }}</p>
                </div>
                <form method="POST" action="{{ route('keranjang.cetak.destroy', $c['id']) }}" onsubmit="return confirm('Hapus pesanan cetak ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm font-semibold text-brand underline">Hapus</button>
                </form>
                <p class="w-24 text-right font-bold">Rp{{ number_format($c['harga'], 0, ',', '.') }}</p>
            </div>
        @endforeach

        <a href="{{ route('cetak') }}"
           class="block rounded-2xl border-2 border-dashed border-[#e3d2b3] py-4 text-center text-sm font-semibold text-navy hover:bg-cream-dark">
            + Tambah layanan cetak dokumen
        </a>
    </div>

    {{-- ================= RINGKASAN ================= --}}
    <aside class="card p-5">
        <h2 class="heading text-lg">Ringkasan Belanja</h2>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-gray-500">Produk (<span id="ringkas-qty"></span>)</dt><dd id="ringkas-produk"></dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Layanan cetak</dt><dd>Rp{{ number_format($cetak->sum('harga'), 0, ',', '.') }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Ongkos kirim</dt><dd class="font-semibold text-success">Pick-up · Rp0</dd></div>
        </dl>
        <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
            <span class="font-semibold">Total</span>
            <span id="ringkas-total" class="font-heading text-2xl font-bold text-brand"></span>
        </div>
        @if ($items->isNotEmpty() || $cetak->isNotEmpty())
            @if ($terverifikasi)
                <a href="{{ route('checkout') }}" class="btn-primary mt-4 w-full">Checkout</a>
            @else
                {{-- Belum verifikasi email: jelaskan langsung di sini, bukan dialihkan diam-diam --}}
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                    <p class="font-semibold text-amber-800">Verifikasi email dulu untuk checkout</p>
                    <p class="mt-1 text-amber-700">Kami sudah mengirim link verifikasi ke <b>{{ $email }}</b>. Klik link di email itu, lalu kembali ke sini.</p>
                    <form method="POST" action="{{ route('verification.send') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-amber-300 bg-white py-2.5 font-semibold text-amber-800 hover:bg-amber-100">Kirim ulang link verifikasi</button>
                    </form>
                </div>
                <button type="button" disabled class="btn-primary mt-3 w-full cursor-not-allowed opacity-50">Checkout</button>
            @endif
        @endif
        <p class="mt-3 text-xs text-gray-500">Pesanan diambil langsung di toko. Order ID terbit setelah pembayaran QRIS terverifikasi.</p>
    </aside>
</div>

<script>
    const HARGA_CETAK = {{ $cetak->sum('harga') }};
    const JUMLAH_CETAK = {{ $cetak->count() }};
    const CSRF = @json(csrf_token());
    const URL_ITEM = @json(route('keranjang.update', '__ID__'));
    const rupiah = n => 'Rp' + n.toLocaleString('id-ID');

    // Total di sini hanya tampilan; total final dihitung ulang di server saat checkout
    function hitung() {
        let totalQty = 0, totalProduk = 0;
        document.querySelectorAll('.item').forEach(row => {
            const qty = parseInt(row.querySelector('.qty').value) || 1;
            const sub = qty * parseInt(row.dataset.harga);
            row.querySelector('.subtotal').textContent = rupiah(sub);
            totalQty += qty;
            totalProduk += sub;
        });
        document.getElementById('jumlah-item').textContent = totalQty + JUMLAH_CETAK;
        document.getElementById('ringkas-qty').textContent = totalQty;
        document.getElementById('ringkas-produk').textContent = rupiah(totalProduk);
        document.getElementById('ringkas-total').textContent = rupiah(totalProduk + HARGA_CETAK);
    }

    async function kirim(row, method, body) {
        const res = await fetch(URL_ITEM.replace('__ID__', row.dataset.id), {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message ?? data.pesan ?? 'Gagal menyimpan, coba lagi.');
        return data;
    }

    // Simpan jumlah ke server (ditunda sebentar supaya klik +/− beruntun hanya dikirim sekali)
    function simpanQty(row) {
        const input = row.querySelector('.qty');
        const stok = parseInt(row.dataset.stok);
        input.value = Math.min(stok, Math.max(1, parseInt(input.value) || 1));
        row.querySelector('.peringatan-stok').style.display = parseInt(input.value) > stok ? '' : 'none';
        hitung();

        clearTimeout(row._timer);
        row._timer = setTimeout(async () => {
            try {
                const data = await kirim(row, 'PATCH', { qty: parseInt(input.value) });
                input.value = data.qty;
            } catch (e) {
                alert(e.message);
            }
            hitung();
        }, 400);
    }

    // Stok live dari database: batas jumlah & peringatan ikut diperbarui
    document.addEventListener('stok-live', e => {
        document.querySelectorAll('.item').forEach(row => {
            const stok = e.detail[row.dataset.produk];
            if (stok === undefined) return;
            row.dataset.stok = stok;
            const input = row.querySelector('.qty');
            input.max = Math.max(1, stok);
            row.querySelector('.peringatan-stok').style.display = parseInt(input.value) > stok ? '' : 'none';
        });
    });

    document.querySelectorAll('.item').forEach(row => {
        const input = row.querySelector('.qty');
        row.querySelector('.btn-kurang').onclick = () => { input.value = +input.value - 1; simpanQty(row); };
        row.querySelector('.btn-tambah').onclick = () => { input.value = +input.value + 1; simpanQty(row); };
        input.onchange = () => simpanQty(row);
        row.querySelector('.btn-hapus').onclick = async () => {
            try {
                await kirim(row, 'DELETE');
                row.remove();
                hitung();
                if (!document.querySelector('.item') && !JUMLAH_CETAK) location.reload();
            } catch (e) {
                alert(e.message);
            }
        };
    });

    hitung();
</script>
@endsection

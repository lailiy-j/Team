@extends('layouts.admin')

@section('title', 'Katalog Produk')

@section('header-right')
    <button type="button" onclick="tambahProduk()" class="btn-primary">+ Tambah Produk</button>
@endsection

{{-- Data dari Admin\ProductController@index: $produk (data halaman ini), $halaman (paginator), $kategori --}}

@section('content')
<div class="grid items-start gap-6 xl:grid-cols-[1fr_380px]">

    {{-- ================= TABEL PRODUK ================= --}}
    {{-- min-w-0: tabel lebar cukup di-scroll di dalam kartu, kolom grid tidak ikut melebar --}}
    <div class="card min-w-0 p-5">
        {{-- Filter dikirim ke server (GET) --}}
        <form id="form-filter" action="{{ route('admin.produk') }}" method="GET" class="grid gap-3 md:grid-cols-[2fr_1fr_1fr]">
            <div class="relative">
                <svg class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input id="f-cari" name="cari" value="{{ request('cari') }}" type="search" placeholder="Cari nama produk lalu Enter..." class="input pl-10">
            </div>
            <select id="f-kategori" name="kategori" class="input" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
            <select id="f-stok" name="stok" class="input" onchange="this.form.submit()">
                <option value="">Semua stok</option>
                <option value="tersedia" @selected(request('stok') === 'tersedia')>Tersedia</option>
                <option value="menipis" @selected(request('stok') === 'menipis')>Menipis (&lt; 10)</option>
                <option value="habis" @selected(request('stok') === 'habis')>Habis</option>
            </select>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead>
                    <tr class="border-b border-line text-left text-xs font-bold tracking-wider text-gray-500">
                        <th class="px-2 py-3">PRODUK</th>
                        <th class="px-2 py-3">KATEGORI</th>
                        <th class="px-2 py-3">HARGA</th>
                        <th class="px-2 py-3">STOK</th>
                        <th class="px-2 py-3">BEST<br>SELLER</th>
                        <th class="px-2 py-3"></th>
                    </tr>
                </thead>
                <tbody id="tabel"></tbody>
            </table>
        </div>

        <div class="mt-4 flex items-center justify-between text-sm text-gray-500">
            <span>Menampilkan {{ $halaman->count() }} dari {{ $halaman->total() }} produk</span>
            <span class="flex items-center gap-2">
                @if ($halaman->onFirstPage())
                    <span class="grid h-8 w-8 place-items-center rounded-md border border-line opacity-40">‹</span>
                @else
                    <a href="{{ $halaman->previousPageUrl() }}" class="grid h-8 w-8 place-items-center rounded-md border border-line hover:border-navy">‹</a>
                @endif
                Halaman {{ $halaman->currentPage() }} dari {{ $halaman->lastPage() }}
                @if ($halaman->hasMorePages())
                    <a href="{{ $halaman->nextPageUrl() }}" class="grid h-8 w-8 place-items-center rounded-md border border-line hover:border-navy">›</a>
                @else
                    <span class="grid h-8 w-8 place-items-center rounded-md border border-line opacity-40">›</span>
                @endif
            </span>
        </div>
    </div>

    {{-- ================= PANEL EDIT / TAMBAH ================= --}}
    <form id="panel" method="POST" action="{{ route('admin.produk.store') }}" enctype="multipart/form-data" class="card sticky top-6 p-6"
          onsubmit="const b = document.getElementById('tombol-simpan'); b.disabled = true; b.textContent = 'Menyimpan...';">
        @csrf
        <input type="hidden" name="_method" value="POST" id="input-method">
        <input type="hidden" name="_id" value="" id="input-id">

        <div class="flex items-center justify-between">
            <h2 id="judul-panel" class="heading text-xl">Edit Produk</h2>
            <button type="button" onclick="tutupPanel()" class="grid h-10 w-10 place-items-center rounded-lg border border-line text-gray-500 hover:bg-cream" aria-label="Tutup">✕</button>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $e)
                    <p>{{ $e }}</p>
                @endforeach
            </div>
        @endif

        <label class="mt-5 flex h-32 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-[#e3d2b3] bg-cream text-sm text-gray-600">
            <input type="file" name="foto" id="input-foto" accept="image/*" class="sr-only">
            <img id="preview-foto" class="hidden h-full w-full object-contain" alt="">
            <span id="teks-foto" class="flex flex-col items-center"><span class="text-xl text-brand">⬆</span>Unggah foto produk (maks. 2 MB)</span>
        </label>

        <div class="mt-4 space-y-4">
            <div>
                <label class="label">Nama produk</label>
                <input name="nama" class="input" required>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label">Harga (Rp)</label>
                    <input name="harga" type="number" min="0" class="input" required>
                </div>
                <div>
                    <label class="label">Stok</label>
                    <input name="stok" type="number" min="0" class="input" required>
                </div>
            </div>
            <div class="grid grid-cols-[2fr_1fr] gap-3">
                <div>
                    <label class="label">Kategori <a href="{{ route('admin.kategori') }}" class="ml-1 text-xs font-normal text-brand underline">kelola</a></label>
                    <select name="category_id" class="input">
                        @foreach ($kategori as $k)
                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Satuan</label>
                    <input name="satuan" class="input" maxlength="20" placeholder="pcs">
                </div>
            </div>
            <div>
                <label class="label">Deskripsi</label>
                <textarea name="deskripsi" rows="3" class="input"></textarea>
            </div>

            {{-- Pilihan warna (boleh kosong) → dipilih pelanggan di halaman detail --}}
            <div>
                <div class="flex items-center justify-between">
                    <label class="label mb-0">Pilihan warna</label>
                    <button type="button" onclick="tambahBaris('warna')" class="text-xs font-semibold text-brand">+ Warna</button>
                </div>
                <div id="daftar-warna" class="mt-2 space-y-2"></div>
            </div>

            {{-- Spesifikasi: pasangan label → nilai --}}
            <div>
                <div class="flex items-center justify-between">
                    <label class="label mb-0">Spesifikasi</label>
                    <button type="button" onclick="tambahBaris('spesifikasi')" class="text-xs font-semibold text-brand">+ Baris</button>
                </div>
                <div id="daftar-spesifikasi" class="mt-2 space-y-2"></div>
            </div>

            {{-- Foto tambahan (selain foto utama), maks. {{ $maksFoto }} --}}
            <div>
                <label class="label">Foto tambahan <span class="font-normal text-gray-500">(maks. {{ $maksFoto }})</span></label>
                <div id="foto-tambahan" class="grid grid-cols-3 gap-2"></div>
                <input type="file" name="foto_tambahan[]" id="input-foto-tambahan" accept="image/*" multiple
                       class="mt-2 block w-full text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-cream-dark file:px-3 file:py-1.5 file:font-semibold">
            </div>
            <label class="flex cursor-pointer items-start gap-3 text-sm font-medium">
                <input name="best" type="checkbox" value="1" class="mt-0.5 h-5 w-5 accent-brand">
                Tandai sebagai Best Seller (dipakai AI chatbot)
            </label>
        </div>

        <div class="mt-6 grid grid-cols-[1fr_2fr] gap-3">
            <button type="button" onclick="tutupPanel()" class="rounded-lg border border-line py-3 font-semibold text-navy hover:bg-cream">Batal</button>
            <button type="submit" id="tombol-simpan" class="btn-primary">Simpan Perubahan</button>
        </div>
        <button type="button" id="tombol-hapus" onclick="hapusProduk()" class="mt-3 w-full text-sm font-semibold text-brand hover:underline">Hapus produk ini</button>
    </form>
</div>

{{-- Form terpisah untuk hapus (form tidak boleh bersarang di dalam panel) --}}
<form id="form-hapus" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<script>
    const PRODUK = @json($produk);
    const ASSET = @json(asset(''));
    const CSRF = @json(csrf_token());
    const URL_STORE = @json(route('admin.produk.store'));
    const URL_UPDATE = @json(route('admin.produk.update', '__ID__'));
    const URL_BEST = @json(route('admin.produk.best', '__ID__'));
    const URL_DESTROY = @json(route('admin.produk.destroy', '__ID__'));
    const MAKS_FOTO = @json($maksFoto);
    let idEdit = null;
    let nomorBaris = 0;
    const form = document.getElementById('panel');

    // ---------- Warna & spesifikasi (baris dinamis) ----------
    function tambahBaris(jenis, data = {}) {
        const n = nomorBaris++;
        const baris = document.createElement('div');
        baris.className = 'flex items-center gap-2';
        baris.innerHTML = jenis === 'warna'
            ? `<input type="color" name="warna[${n}][kode]" value="${esc(data.kode ?? '#1f1f1f')}" class="h-10 w-12 shrink-0 cursor-pointer rounded border border-line">
               <input name="warna[${n}][nama]" value="${esc(data.nama ?? '')}" maxlength="30" placeholder="Nama warna, mis. Hitam" class="input">`
            : `<input name="spesifikasi[${n}][label]" value="${esc(data.label ?? '')}" maxlength="50" placeholder="Label, mis. Merek" class="input">
               <input name="spesifikasi[${n}][nilai]" value="${esc(data.nilai ?? '')}" maxlength="200" placeholder="Nilai" class="input">`;
        const hapus = document.createElement('button');
        hapus.type = 'button';
        hapus.className = 'grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-line text-gray-500 hover:border-brand hover:text-brand';
        hapus.setAttribute('aria-label', 'Hapus baris');
        hapus.textContent = '✕';
        hapus.onclick = () => baris.remove();
        baris.append(hapus);
        document.getElementById('daftar-' + jenis).append(baris);
    }

    function isiDetail(warna, spesifikasi) {
        document.getElementById('daftar-warna').innerHTML = '';
        document.getElementById('daftar-spesifikasi').innerHTML = '';
        (warna ?? []).forEach(w => tambahBaris('warna', w));
        (spesifikasi ?? []).forEach(([label, nilai]) => tambahBaris('spesifikasi', { label, nilai }));
    }

    // ---------- Foto tambahan: centang untuk menghapus ----------
    function renderFotoTambahan(p, dihapus = []) {
        const foto = p?.foto_tambahan ?? [];
        document.getElementById('foto-tambahan').innerHTML = foto.map(f => `
            <label class="relative block cursor-pointer overflow-hidden rounded-lg border border-line" title="Centang untuk menghapus">
                <img src="${ASSET}${esc(f.path)}" class="h-20 w-full object-cover" alt="">
                <span class="absolute inset-x-0 bottom-0 flex items-center gap-1 bg-white/90 px-1.5 py-0.5 text-[11px] font-semibold text-brand">
                    <input type="checkbox" name="hapus_foto[]" value="${f.id}" ${dihapus.includes(String(f.id)) ? 'checked' : ''} class="accent-brand"> hapus
                </span>
            </label>`).join('');
        document.getElementById('input-foto-tambahan').value = '';
    }

    function hapusProduk() {
        const p = PRODUK.find(x => x.id === idEdit);
        if (!p || !confirm(`Hapus produk "${p.nama}"? Produk juga hilang dari keranjang pelanggan. Nota lama tetap utuh.`)) return;
        const f = document.getElementById('form-hapus');
        f.action = URL_DESTROY.replace('__ID__', p.id);
        f.submit();
    }

    // Teks dari database di-escape sebelum dimasukkan ke HTML
    function esc(teks) {
        return String(teks ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    // ---------- Tabel ----------
    function infoStok(stok) {
        if (stok === 0) return '<span class="font-bold text-brand">Habis</span>';
        if (stok < 10) return `<span class="font-bold text-warning">${stok} · menipis</span>`;
        return `<span class="font-semibold">${stok}</span>`;
    }

    function renderTabel() {
        document.getElementById('tabel').innerHTML = PRODUK.map(p => `
            <tr class="border-b border-line last:border-0 ${p.id === idEdit ? 'bg-cream' : ''}">
                <td class="px-2 py-3">
                    <div class="flex items-center gap-3">
                        <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-cream-dark">
                            ${p.gambar ? `<img src="${ASSET}${esc(p.gambar)}" class="h-full w-full object-cover" alt="">` : ''}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">${esc(p.nama)}</p>
                            <p class="text-xs text-gray-500">SKU ${esc(p.sku)}</p>
                        </div>
                    </div>
                </td>
                <td class="px-2 py-3 text-gray-600">${esc(p.kategori)}</td>
                <td class="px-2 py-3 font-semibold">${rupiah(p.harga)}</td>
                <td class="px-2 py-3">${infoStok(p.stok)}</td>
                <td class="px-2 py-3">
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" class="peer sr-only" ${p.best ? 'checked' : ''} onchange="toggleBest(${p.id}, this)">
                        <span class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-success"></span>
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </label>
                </td>
                <td class="px-2 py-3 text-right">
                    <button type="button" onclick="editProduk(${p.id})" class="grid h-10 w-10 place-items-center rounded-lg border border-line hover:border-navy" aria-label="Edit">
                        <svg class="h-4 w-4 text-navy" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg>
                    </button>
                </td>
            </tr>`).join('') || `<tr><td colspan="6" class="py-8 text-center text-gray-400">Produk tidak ditemukan.</td></tr>`;
    }

    // Simpan langsung ke server tanpa reload
    async function toggleBest(id, checkbox) {
        const p = PRODUK.find(x => x.id === id);
        const nilai = checkbox.checked;
        try {
            const res = await fetch(URL_BEST.replace('__ID__', id), {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ best: nilai }),
            });
            if (!res.ok) throw new Error();
            const data = await res.json();
            p.best = data.best;
            if (id === idEdit) form.best.checked = data.best;
            toast(data.pesan);
        } catch (e) {
            checkbox.checked = !nilai;
            toast('Gagal menyimpan, coba lagi');
        }
    }

    // ---------- Panel ----------
    function setFoto(src) {
        const img = document.getElementById('preview-foto');
        img.style.display = src ? 'block' : 'none';
        document.getElementById('teks-foto').style.display = src ? 'none' : 'flex';
        if (src) img.src = src;
    }

    function modeEdit(id) {
        idEdit = id;
        form.action = URL_UPDATE.replace('__ID__', id);
        document.getElementById('input-method').value = 'PUT';
        document.getElementById('input-id').value = id;
        document.getElementById('judul-panel').textContent = 'Edit Produk';
        document.getElementById('tombol-simpan').textContent = 'Simpan Perubahan';
        document.getElementById('tombol-hapus').style.display = '';
    }

    function modeTambah() {
        idEdit = null;
        form.action = URL_STORE;
        document.getElementById('input-method').value = 'POST';
        document.getElementById('input-id').value = '';
        document.getElementById('judul-panel').textContent = 'Tambah Produk';
        document.getElementById('tombol-simpan').textContent = 'Simpan Produk';
        document.getElementById('tombol-hapus').style.display = 'none';
    }

    function editProduk(id) {
        const p = PRODUK.find(x => x.id === id);
        if (!p) return tambahProduk();
        modeEdit(id);
        form.reset();
        form.nama.value = p.nama;
        form.harga.value = p.harga;
        form.stok.value = p.stok;
        form.category_id.value = p.category_id;
        form.deskripsi.value = p.deskripsi;
        form.satuan.value = p.satuan;
        form.best.checked = p.best;
        setFoto(p.gambar ? ASSET + p.gambar : null);
        isiDetail(p.warna, p.spesifikasi);
        renderFotoTambahan(p);
        form.style.display = '';
        renderTabel();
    }

    function tambahProduk() {
        modeTambah();
        form.reset();
        setFoto(null);
        isiDetail([], []);
        renderFotoTambahan(null);
        form.style.display = '';
        form.nama.focus();
        renderTabel();
    }

    function tutupPanel() {
        form.style.display = 'none';
        idEdit = null;
        renderTabel();
    }

    document.getElementById('input-foto').addEventListener('change', e => {
        const file = e.target.files[0];
        if (file) setFoto(URL.createObjectURL(file));
    });

    // ---------- Stok live: tabel ikut berubah saat ada pembelian (tiap 15 detik) ----------
    const URL_STOK = @json(route('stok'));
    async function cekStok() {
        if (document.hidden || !PRODUK.length) return;
        try {
            const res = await fetch(URL_STOK + '?' + PRODUK.map(p => 'id[]=' + p.id).join('&'), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const stok = await res.json();
            let berubah = false;
            PRODUK.forEach(p => {
                if (stok[p.id] !== undefined && stok[p.id] !== p.stok) { p.stok = stok[p.id]; berubah = true; }
            });
            if (berubah) renderTabel(); // panel edit tidak disentuh supaya isian admin tidak hilang
        } catch (e) { /* koneksi putus sementara */ }
    }
    setInterval(cekStok, 15000);

    // ---------- Saat halaman dibuka ----------
    @if ($errors->any())
        // Validasi gagal: buka lagi panel dengan isian sebelumnya
        @json(old('_id')) ? modeEdit(Number(@json(old('_id')))) : modeTambah();
        form.nama.value = @json(old('nama', ''));
        form.harga.value = @json(old('harga', ''));
        form.stok.value = @json(old('stok', ''));
        form.category_id.value = @json(old('category_id', ''));
        form.deskripsi.value = @json(old('deskripsi', ''));
        form.satuan.value = @json(old('satuan', ''));
        form.best.checked = @json((bool) old('best'));
        const lama = PRODUK.find(x => x.id === idEdit);
        setFoto(lama && lama.gambar ? ASSET + lama.gambar : null);
        isiDetail(
            {{ Js::from(array_values((array) old('warna', []))) }},
            {{ Js::from(collect((array) old('spesifikasi', []))->map(fn ($s) => [$s['label'] ?? '', $s['nilai'] ?? ''])->values()) }}
        );
        renderFotoTambahan(lama, {{ Js::from(array_map('strval', (array) old('hapus_foto', []))) }});
        renderTabel();
    @elseif (session('edit'))
        editProduk(@json(session('edit')));
    @else
        PRODUK.length ? editProduk(PRODUK[0].id) : tambahProduk();
    @endif

    @if (session('success') || session('error'))
        toast(@json(session('success') ?? session('error')));
    @endif
</script>
@endsection

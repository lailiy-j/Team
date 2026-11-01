@extends('layouts.admin')

@section('title', 'Katalog Produk')

@section('header-right')
    <button type="button" onclick="tambahProduk()" class="btn-primary">+ Tambah Produk</button>
@endsection

@php
    // ===== Data dummy (nanti diganti data dari backend) =====
    $produk = [
        ['id' => 1, 'nama' => 'Pulpen Gel 0.5 mm',       'sku' => 'AT-001', 'kategori' => 'Alat Tulis',           'harga' => 3500,  'stok' => 96,  'best' => true,  'deskripsi' => 'Pulpen gel ujung 0,5 mm, tinta cepat kering.', 'gambar' => 'images/produk/pulpen-gel.jpeg'],
        ['id' => 2, 'nama' => 'Buku Tulis 58 Lembar',    'sku' => 'BK-014', 'kategori' => 'Buku & Kertas',        'harga' => 4000,  'stok' => 120, 'best' => true,  'deskripsi' => 'Buku tulis bergaris 58 lembar.',              'gambar' => 'images/produk/buku-tulis-58.jpeg'],
        ['id' => 3, 'nama' => 'Kertas HVS A4 70gsm',     'sku' => 'BK-020', 'kategori' => 'Buku & Kertas',        'harga' => 52000, 'stok' => 8,   'best' => true,  'deskripsi' => 'Kertas HVS A4 70gsm, 1 rim isi 500 lembar.',  'gambar' => 'images/produk/hvs-a4.jpeg'],
        ['id' => 4, 'nama' => 'Pensil 2B Kayu',          'sku' => 'AT-007', 'kategori' => 'Alat Tulis',           'harga' => 3000,  'stok' => 200, 'best' => false, 'deskripsi' => '', 'gambar' => null],
        ['id' => 5, 'nama' => 'Spidol Whiteboard Hitam', 'sku' => 'AT-019', 'kategori' => 'Alat Tulis',           'harga' => 8000,  'stok' => 0,   'best' => false, 'deskripsi' => '', 'gambar' => null],
        ['id' => 6, 'nama' => 'Pensil Warna isi 12',     'sku' => 'GS-003', 'kategori' => 'Gambar & Seni',        'harga' => 18000, 'stok' => 24,  'best' => true,  'deskripsi' => '', 'gambar' => null],
        ['id' => 7, 'nama' => 'Tempat Pensil Kain',      'sku' => 'PS-011', 'kategori' => 'Perlengkapan Sekolah', 'harga' => 25000, 'stok' => 15,  'best' => false, 'deskripsi' => '', 'gambar' => null],
    ];

    $kategori = ['Alat Tulis', 'Buku & Kertas', 'Perlengkapan Sekolah', 'Gambar & Seni', 'Map & Arsip', 'Aksesoris Meja'];
@endphp

@section('content')
<div class="grid items-start gap-6 xl:grid-cols-[1fr_380px]">

    {{-- ================= TABEL PRODUK ================= --}}
    <div class="card p-5">
        <div class="grid gap-3 md:grid-cols-[2fr_1fr_1fr]">
            <div class="relative">
                <svg class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input id="f-cari" type="search" placeholder="Cari nama produk..." class="input pl-10">
            </div>
            <select id="f-kategori" class="input">
                <option value="">Semua kategori</option>
                @foreach ($kategori as $k)
                    <option>{{ $k }}</option>
                @endforeach
            </select>
            <select id="f-stok" class="input">
                <option value="">Semua stok</option>
                <option value="tersedia">Tersedia</option>
                <option value="menipis">Menipis (&lt; 10)</option>
                <option value="habis">Habis</option>
            </select>
        </div>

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

        <div class="mt-4 flex justify-between text-sm text-gray-500">
            <span>Menampilkan <span id="jumlah-tampil"></span> dari 128 produk</span>
            <span>Halaman 1 dari 19</span>
        </div>
    </div>

    {{-- ================= PANEL EDIT / TAMBAH ================= --}}
    <form id="panel" class="card sticky top-6 p-6" onsubmit="simpan(event)">
        <div class="flex items-center justify-between">
            <h2 id="judul-panel" class="heading text-xl">Edit Produk</h2>
            <button type="button" onclick="tutupPanel()" class="grid h-10 w-10 place-items-center rounded-lg border border-line text-gray-500 hover:bg-cream" aria-label="Tutup">✕</button>
        </div>

        <label class="mt-5 flex h-32 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-[#e3d2b3] bg-cream text-sm text-gray-600">
            <input type="file" name="foto" id="input-foto" accept="image/*" class="sr-only">
            <img id="preview-foto" class="hidden h-full w-full object-contain" alt="">
            <span id="teks-foto" class="flex flex-col items-center"><span class="text-xl text-brand">⬆</span>Unggah foto produk</span>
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
            <div>
                <label class="label">Kategori</label>
                <select name="kategori" class="input">
                    @foreach ($kategori as $k)
                        <option>{{ $k }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Deskripsi</label>
                <textarea name="deskripsi" rows="3" class="input"></textarea>
            </div>
            <label class="flex cursor-pointer items-start gap-3 text-sm font-medium">
                <input name="best" type="checkbox" class="mt-0.5 h-5 w-5 accent-brand">
                Tandai sebagai Best Seller (dipakai AI chatbot)
            </label>
        </div>

        <div class="mt-6 grid grid-cols-[1fr_2fr] gap-3">
            <button type="button" onclick="tutupPanel()" class="rounded-lg border border-line py-3 font-semibold text-navy hover:bg-cream">Batal</button>
            <button type="submit" id="tombol-simpan" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>

<script>
    const PRODUK = @json($produk);
    const ASSET = @json(asset(''));
    let idEdit = null;
    const form = document.getElementById('panel');

    // ---------- Tabel ----------
    function infoStok(stok) {
        if (stok === 0) return '<span class="font-bold text-brand">Habis</span>';
        if (stok < 10) return `<span class="font-bold text-warning">${stok} · menipis</span>`;
        return `<span class="font-semibold">${stok}</span>`;
    }

    function renderTabel() {
        const cari = document.getElementById('f-cari').value.toLowerCase();
        const kat = document.getElementById('f-kategori').value;
        const stok = document.getElementById('f-stok').value;

        const data = PRODUK.filter(p =>
            p.nama.toLowerCase().includes(cari) &&
            (!kat || p.kategori === kat) &&
            (!stok || (stok === 'habis' && p.stok === 0) || (stok === 'menipis' && p.stok > 0 && p.stok < 10) || (stok === 'tersedia' && p.stok > 0))
        );

        document.getElementById('jumlah-tampil').textContent = data.length;
        document.getElementById('tabel').innerHTML = data.map(p => `
            <tr class="border-b border-line last:border-0 ${p.id === idEdit ? 'bg-cream' : ''}">
                <td class="px-2 py-3">
                    <div class="flex items-center gap-3">
                        <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-cream-dark">
                            ${p.gambar ? `<img src="${ASSET}${p.gambar}" class="h-full w-full object-cover" alt="">` : ''}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">${p.nama}</p>
                            <p class="text-xs text-gray-500">SKU ${p.sku}</p>
                        </div>
                    </div>
                </td>
                <td class="px-2 py-3 text-gray-600">${p.kategori}</td>
                <td class="px-2 py-3 font-semibold">${rupiah(p.harga)}</td>
                <td class="px-2 py-3">${infoStok(p.stok)}</td>
                <td class="px-2 py-3">
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" class="peer sr-only" ${p.best ? 'checked' : ''} onchange="toggleBest(${p.id}, this.checked)">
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

    function toggleBest(id, nilai) {
        const p = PRODUK.find(x => x.id === id);
        p.best = nilai;
        if (id === idEdit) form.best.checked = nilai;
        toast(p.nama + (nilai ? ' ditandai Best Seller' : ' bukan Best Seller lagi'));
    }

    // ---------- Panel ----------
    function setFoto(src) {
        const img = document.getElementById('preview-foto');
        img.style.display = src ? 'block' : 'none';
        document.getElementById('teks-foto').style.display = src ? 'none' : 'flex';
        if (src) img.src = src;
    }

    function editProduk(id) {
        const p = PRODUK.find(x => x.id === id);
        idEdit = id;
        document.getElementById('judul-panel').textContent = 'Edit Produk';
        document.getElementById('tombol-simpan').textContent = 'Simpan Perubahan';
        form.nama.value = p.nama;
        form.harga.value = p.harga;
        form.stok.value = p.stok;
        form.kategori.value = p.kategori;
        form.deskripsi.value = p.deskripsi;
        form.best.checked = p.best;
        setFoto(p.gambar ? ASSET + p.gambar : null);
        form.style.display = '';
        renderTabel();
    }

    function tambahProduk() {
        idEdit = null;
        form.reset();
        setFoto(null);
        document.getElementById('judul-panel').textContent = 'Tambah Produk';
        document.getElementById('tombol-simpan').textContent = 'Simpan Produk';
        form.style.display = '';
        form.nama.focus();
        renderTabel();
    }

    function tutupPanel() {
        form.style.display = 'none';
        idEdit = null;
        renderTabel();
    }

    function simpan(e) {
        e.preventDefault();
        const data = {
            nama: form.nama.value,
            harga: parseInt(form.harga.value),
            stok: parseInt(form.stok.value),
            kategori: form.kategori.value,
            deskripsi: form.deskripsi.value,
            best: form.best.checked,
        };

        if (idEdit) {
            Object.assign(PRODUK.find(x => x.id === idEdit), data);
            toast('Perubahan disimpan');
        } else {
            const id = Math.max(...PRODUK.map(p => p.id)) + 1;
            PRODUK.unshift({ id, sku: 'BARU-' + id, gambar: null, ...data });
            idEdit = id;
            toast('Produk baru ditambahkan');
        }
        renderTabel();
    }

    document.getElementById('input-foto').addEventListener('change', e => {
        const file = e.target.files[0];
        if (file) setFoto(URL.createObjectURL(file));
    });

    ['f-cari', 'f-kategori', 'f-stok'].forEach(id =>
        document.getElementById(id).addEventListener('input', renderTabel));

    editProduk(1);
</script>
@endsection

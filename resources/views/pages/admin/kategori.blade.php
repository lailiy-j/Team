@extends('layouts.admin')

@section('title', 'Kategori Produk')

@section('header-right')
    <button type="button" onclick="tambahKategori()" class="btn-primary">+ Tambah Kategori</button>
@endsection

{{-- Data dari Admin\CategoryController@index: $kategori --}}

@section('content')
<div class="grid items-start gap-6 xl:grid-cols-[1fr_380px]">

    {{-- ================= TABEL KATEGORI ================= --}}
    <div class="card overflow-x-auto p-5">
        <table class="w-full min-w-[560px] text-sm">
            <thead>
                <tr class="border-b border-line text-left text-xs font-bold tracking-wider text-gray-500">
                    <th class="px-2 py-3">KATEGORI</th>
                    <th class="px-2 py-3">KODE SKU</th>
                    <th class="px-2 py-3">PRODUK</th>
                    <th class="px-2 py-3">KATA KUNCI CHATBOT</th>
                    <th class="px-2 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kategori as $k)
                    <tr class="border-b border-line last:border-0">
                        <td class="px-2 py-3 font-semibold text-gray-900">{{ $k['nama'] }}</td>
                        <td class="px-2 py-3 font-mono">{{ $k['kode'] }}</td>
                        <td class="px-2 py-3">{{ $k['jumlah'] }}</td>
                        <td class="max-w-xs truncate px-2 py-3 text-gray-500" title="{{ $k['keywords'] }}">{{ $k['keywords'] ?: '-' }}</td>
                        <td class="px-2 py-3">
                            <div class="flex justify-end gap-2">
                                <button type="button" onclick="editKategori({{ $k['id'] }})" class="rounded-lg border border-line px-3 py-1.5 font-semibold text-navy hover:border-navy">Edit</button>
                                <form method="POST" action="{{ route('admin.kategori.destroy', $k['id']) }}"
                                      onsubmit="return confirm(@js('Hapus kategori ' . $k['nama'] . '?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" @disabled($k['jumlah'] > 0)
                                            title="{{ $k['jumlah'] > 0 ? 'Masih punya produk' : 'Hapus' }}"
                                            class="rounded-lg border border-line px-3 py-1.5 font-semibold text-brand hover:border-brand disabled:cursor-not-allowed disabled:opacity-40">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-gray-400">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ================= FORM TAMBAH / EDIT ================= --}}
    <form id="panel" method="POST" action="{{ route('admin.kategori.store') }}" class="card sticky top-6 p-6"
          onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Menyimpan...';">
        @csrf
        <input type="hidden" name="_method" value="POST" id="input-method">
        <input type="hidden" name="_id" value="" id="input-id">

        <h2 id="judul-panel" class="heading text-xl">Tambah Kategori</h2>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $e)
                    <p>{{ $e }}</p>
                @endforeach
            </div>
        @endif

        <div class="mt-4 space-y-4">
            <div>
                <label class="label" for="nama">Nama kategori</label>
                <input id="nama" name="nama" class="input" maxlength="50" required>
            </div>
            <div>
                <label class="label" for="kode">Kode SKU (2–5 huruf)</label>
                <input id="kode" name="kode" class="input uppercase" maxlength="5" pattern="[A-Za-z]{2,5}" required placeholder="mis. AT">
                <p id="info-kode" class="mt-1 text-xs text-gray-500">Awalan SKU produk, mis. AT-001. Tidak bisa diubah setelah kategori punya produk.</p>
            </div>
            <div>
                <label class="label" for="keywords">Kata kunci chatbot</label>
                <textarea id="keywords" name="keywords" rows="3" class="input" placeholder="pulpen, bolpen, pena"></textarea>
                <p class="mt-1 text-xs text-gray-500">Pisahkan dengan koma. Dipakai AI chatbot untuk mengenali kategori dari pertanyaan pelanggan.</p>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-[1fr_2fr] gap-3">
            <button type="button" onclick="tambahKategori()" class="rounded-lg border border-line py-3 font-semibold text-navy hover:bg-cream">Batal</button>
            <button type="submit" id="tombol-simpan" class="btn-primary">Simpan Kategori</button>
        </div>
    </form>
</div>

<script>
    const KATEGORI = @json($kategori);
    const URL_STORE = @json(route('admin.kategori.store'));
    const URL_UPDATE = @json(route('admin.kategori.update', '__ID__'));
    const form = document.getElementById('panel');

    function isiForm(k) {
        form.nama.value = k?.nama ?? '';
        form.kode.value = k?.kode ?? '';
        form.keywords.value = k?.keywords ?? '';
        // Kode dikunci kalau kategori sudah punya produk (dipakai SKU)
        form.kode.readOnly = !!(k && k.jumlah > 0);
        form.kode.classList.toggle('bg-gray-100', form.kode.readOnly);
    }

    function editKategori(id) {
        const k = KATEGORI.find(x => x.id === id);
        if (!k) return tambahKategori();
        form.action = URL_UPDATE.replace('__ID__', id);
        document.getElementById('input-method').value = 'PUT';
        document.getElementById('input-id').value = id;
        document.getElementById('judul-panel').textContent = 'Edit Kategori';
        isiForm(k);
        form.nama.focus();
    }

    function tambahKategori() {
        form.action = URL_STORE;
        document.getElementById('input-method').value = 'POST';
        document.getElementById('input-id').value = '';
        document.getElementById('judul-panel').textContent = 'Tambah Kategori';
        isiForm(null);
        form.nama.focus();
    }

    @if ($errors->any())
        // Validasi gagal: buka lagi form dengan isian sebelumnya
        @json(old('_id')) ? editKategori(Number(@json(old('_id')))) : tambahKategori();
        form.nama.value = @json(old('nama', ''));
        form.kode.value = @json(old('kode', ''));
        form.keywords.value = @json(old('keywords', ''));
    @endif

    @if (session('success') || session('error'))
        toast(@json(session('success') ?? session('error')));
    @endif
</script>
@endsection

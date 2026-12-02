<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /** Foto utama + maks. 3 foto tambahan = 4 foto di halaman detail produk */
    public const MAKS_FOTO_TAMBAHAN = 3;

    /**
     * Daftar produk + filter (cari, kategori, stok) + pagination.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'cari'     => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'stok'     => ['nullable', 'in:tersedia,menipis,habis'],
        ]);

        $produk = Product::with(['category', 'images'])
            ->when(! empty($filter['cari']), fn ($q) => $q->whereLike('nama', '%' . $filter['cari'] . '%'))
            ->when(! empty($filter['kategori']), fn ($q) => $q->where('category_id', $filter['kategori']))
            ->when(($filter['stok'] ?? null) === 'tersedia', fn ($q) => $q->where('stok', '>', 0))
            ->when(($filter['stok'] ?? null) === 'menipis', fn ($q) => $q->whereBetween('stok', [1, 9]))
            ->when(($filter['stok'] ?? null) === 'habis', fn ($q) => $q->where('stok', 0))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $data = $produk->getCollection()->map(fn (Product $p) => [
            'id'          => $p->id,
            'nama'        => $p->nama,
            'sku'         => $p->sku,
            'kategori'    => $p->category->nama,
            'category_id' => $p->category_id,
            'harga'       => $p->harga,
            'satuan'      => $p->satuan,
            'stok'        => $p->stok,
            'best'        => $p->best,
            'deskripsi'   => $p->deskripsi ?? '',
            'gambar'      => $p->gambar,
            'warna'       => $p->warna ?? [],
            // Disimpan sebagai {"Label": "Nilai"}, dikirim ke JS sebagai daftar pasangan supaya urutan terjaga
            'spesifikasi' => collect($p->spesifikasi ?? [])->map(fn ($nilai, $label) => [$label, $nilai])->values(),
            'foto_tambahan' => $p->images->map(fn (ProductImage $i) => ['id' => $i->id, 'path' => $i->path])->values(),
        ]);

        return view('pages.admin.produk', [
            'produk'    => $data,
            'halaman'   => $produk,
            'kategori'  => Category::orderBy('id')->get(['id', 'nama']),
            'maksFoto'  => self::MAKS_FOTO_TAMBAHAN,
        ]);
    }

    /**
     * Tambah produk baru. SKU & slug dibuat otomatis oleh model.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->cekJumlahFotoTambahan($request, 0);

        $product = DB::transaction(function () use ($request, $data) {
            $data['gambar'] = $this->simpanFoto($request);
            $product = Product::create($data);
            $this->simpanFotoTambahan($request, $product);

            return $product;
        });

        return redirect()->route('admin.produk')
            ->with('success', 'Produk baru ditambahkan')
            ->with('edit', $product->id);
    }

    /**
     * Simpan perubahan produk.
     */
    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request);

        // Foto tambahan yang dicentang "hapus" (hanya milik produk ini)
        $hapus = $product->images()->whereIn('id', (array) $request->input('hapus_foto', []))->get();
        $this->cekJumlahFotoTambahan($request, $product->images()->count() - $hapus->count());

        if ($request->hasFile('foto')) {
            $this->hapusFoto($product->gambar);
            $data['gambar'] = $this->simpanFoto($request);
        }

        DB::transaction(function () use ($request, $product, $data, $hapus) {
            $product->update($data);

            foreach ($hapus as $foto) {
                $this->hapusFoto($foto->path);
                $foto->delete();
            }

            $this->simpanFotoTambahan($request, $product);
        });

        return back()
            ->with('success', 'Perubahan disimpan')
            ->with('edit', $product->id);
    }

    /**
     * Hapus produk beserta fotonya. Nota lama tetap utuh karena nama & harga
     * sudah disalin ke order_items; produk ini ikut hilang dari keranjang pelanggan.
     */
    public function destroy(Product $product)
    {
        $nama = $product->nama;
        $foto = $product->images->pluck('path')->push($product->gambar);

        $product->delete();
        $foto->each(fn (?string $path) => $this->hapusFoto($path));

        return redirect()->route('admin.produk')->with('success', $nama . ' dihapus');
    }

    /**
     * Toggle Best Seller langsung dari tabel (dipanggil via fetch).
     */
    public function toggleBest(Request $request, Product $product)
    {
        $request->validate(['best' => ['required', 'boolean']]);

        $product->update(['best' => $request->boolean('best')]);

        return response()->json([
            'best'  => $product->best,
            'pesan' => $product->nama . ($product->best ? ' ditandai Best Seller' : ' bukan Best Seller lagi'),
        ]);
    }

    private function validated(Request $request): array
    {
        // Baris warna / spesifikasi yang dibiarkan kosong di form diabaikan
        $request->merge([
            'warna' => collect((array) $request->input('warna', []))
                ->filter(fn ($w) => is_array($w) && trim((string) ($w['nama'] ?? '')) !== '')
                ->values()->all(),
            'spesifikasi' => collect((array) $request->input('spesifikasi', []))
                ->filter(fn ($s) => is_array($s) && trim((string) ($s['label'] ?? '')) !== '')
                ->values()->all(),
        ]);

        $data = $request->validate([
            'nama'        => ['required', 'string', 'max:255'],
            'harga'       => ['required', 'integer', 'min:0'],
            'satuan'      => ['nullable', 'string', 'max:20'],
            'stok'        => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'deskripsi'   => ['nullable', 'string', 'max:2000'],
            'foto'        => ['nullable', 'image', 'max:2048'], // maks. 2 MB
            'foto_tambahan'   => ['nullable', 'array', 'max:' . self::MAKS_FOTO_TAMBAHAN],
            'foto_tambahan.*' => ['image', 'max:2048'],
            'hapus_foto'      => ['nullable', 'array'],
            'hapus_foto.*'    => ['integer'],
            'warna'           => ['array', 'max:10'],
            'warna.*.nama'    => ['required', 'string', 'max:30', 'distinct:ignore_case'],
            'warna.*.kode'    => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'spesifikasi'         => ['array', 'max:15'],
            'spesifikasi.*.label' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
            'spesifikasi.*.nilai' => ['required', 'string', 'max:200'],
        ], [
            'nama.required'        => 'Nama produk wajib diisi.',
            'harga.required'       => 'Harga wajib diisi.',
            'harga.min'            => 'Harga tidak boleh negatif.',
            'stok.required'        => 'Stok wajib diisi.',
            'stok.min'             => 'Stok tidak boleh negatif.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists'   => 'Kategori tidak valid.',
            'foto.image'           => 'File foto harus berupa gambar.',
            'foto.max'             => 'Ukuran foto maksimal 2 MB.',
            'foto_tambahan.max'    => 'Foto tambahan maksimal ' . self::MAKS_FOTO_TAMBAHAN . '.',
            'foto_tambahan.*.image' => 'Foto tambahan harus berupa gambar.',
            'foto_tambahan.*.max'  => 'Ukuran tiap foto tambahan maksimal 2 MB.',
            'warna.max'            => 'Maksimal 10 pilihan warna.',
            'warna.*.nama.distinct' => 'Nama warna tidak boleh sama.',
            'warna.*.nama.max'     => 'Nama warna maksimal 30 karakter.',
            'warna.*.kode.*'       => 'Kode warna tidak valid.',
            'spesifikasi.max'      => 'Maksimal 15 baris spesifikasi.',
            'spesifikasi.*.label.distinct' => 'Label spesifikasi tidak boleh sama.',
            'spesifikasi.*.nilai.required' => 'Isi nilai untuk setiap label spesifikasi.',
        ]);

        $data['best'] = $request->boolean('best');
        $data['satuan'] = trim((string) ($data['satuan'] ?? '')) ?: 'pcs';
        $data['warna'] = collect($data['warna'])
            ->map(fn ($w) => ['nama' => trim($w['nama']), 'kode' => strtolower($w['kode'])])
            ->all() ?: null;
        $data['spesifikasi'] = collect($data['spesifikasi'])
            ->mapWithKeys(fn ($s) => [trim($s['label']) => trim($s['nilai'])])
            ->all() ?: null;

        unset($data['foto'], $data['foto_tambahan'], $data['hapus_foto']);

        return $data;
    }

    private function cekJumlahFotoTambahan(Request $request, int $sisa): void
    {
        $baru = count($request->file('foto_tambahan', []));

        if ($sisa + $baru > self::MAKS_FOTO_TAMBAHAN) {
            throw ValidationException::withMessages([
                'foto_tambahan' => 'Foto tambahan maksimal ' . self::MAKS_FOTO_TAMBAHAN . ' (sudah ada ' . $sisa . '). Hapus foto lama dulu.',
            ]);
        }
    }

    /**
     * Simpan foto ke storage/app/public/produk, kembalikan path yang bisa dipakai asset().
     */
    private function simpanFoto(Request $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        return 'storage/' . $request->file('foto')->store('produk', 'public');
    }

    private function simpanFotoTambahan(Request $request, Product $product): void
    {
        $urutan = (int) $product->images()->max('urutan');

        foreach ($request->file('foto_tambahan', []) as $file) {
            $product->images()->create([
                'path'   => 'storage/' . $file->store('produk', 'public'),
                'urutan' => ++$urutan,
            ]);
        }
    }

    /**
     * Hapus foto lama hasil upload (foto bawaan di public/images tidak dihapus).
     */
    private function hapusFoto(?string $path): void
    {
        if ($path && Str::startsWith($path, 'storage/')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}

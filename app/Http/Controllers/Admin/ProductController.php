<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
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

        $produk = Product::with('category')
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
            'stok'        => $p->stok,
            'best'        => $p->best,
            'deskripsi'   => $p->deskripsi ?? '',
            'gambar'      => $p->gambar,
        ]);

        return view('pages.admin.produk', [
            'produk'    => $data,
            'halaman'   => $produk,
            'kategori'  => Category::orderBy('id')->get(['id', 'nama']),
        ]);
    }

    /**
     * Tambah produk baru. SKU & slug dibuat otomatis oleh model.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['gambar'] = $this->simpanFoto($request);

        $product = Product::create($data);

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

        if ($request->hasFile('foto')) {
            $this->hapusFoto($product->gambar);
            $data['gambar'] = $this->simpanFoto($request);
        }

        $product->update($data);

        return back()
            ->with('success', 'Perubahan disimpan')
            ->with('edit', $product->id);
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
        $data = $request->validate([
            'nama'        => ['required', 'string', 'max:255'],
            'harga'       => ['required', 'integer', 'min:0'],
            'stok'        => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'deskripsi'   => ['nullable', 'string', 'max:2000'],
            'foto'        => ['nullable', 'image', 'max:2048'], // maks. 2 MB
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
        ]);

        unset($data['foto']);
        $data['best'] = $request->boolean('best');

        return $data;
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

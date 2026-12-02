<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Pilihan urutan di halaman katalog (?urut=...).
     */
    private const URUTAN = [
        'best'     => 'Best Seller',
        'termurah' => 'Harga Termurah',
        'termahal' => 'Harga Termahal',
        'terbaru'  => 'Terbaru',
    ];

    /**
     * Beranda: 4 produk best seller.
     */
    public function beranda()
    {
        $bestSeller = Product::with('category')
            ->bestSeller()
            ->orderByDesc('terjual')
            ->take(4)
            ->get()
            ->map(fn (Product $p) => $this->toCard($p) + ['info' => 'Terjual ' . $p->terjual_label]);

        return view('pages.user.beranda', compact('bestSeller'));
    }

    /**
     * Katalog: filter kategori/harga/stok, pencarian, urutan, pagination.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'kategori'      => ['nullable', 'array'],
            'kategori.*'    => ['string'],
            'harga_min'     => ['nullable', 'integer', 'min:0'],
            'harga_max'     => ['nullable', 'integer', 'min:0'],
            'stok_tersedia' => ['nullable', 'boolean'],
            'cari'          => ['nullable', 'string', 'max:100'],
            'urut'          => ['nullable', 'in:' . implode(',', array_keys(self::URUTAN))],
        ]);

        $dipilih = $filter['kategori'] ?? [];
        $urut = $filter['urut'] ?? 'best';

        $query = Product::with('category')
            ->when($dipilih, fn ($q) => $q->whereHas('category', fn ($c) => $c->whereIn('nama', $dipilih)))
            ->when(isset($filter['harga_min']), fn ($q) => $q->where('harga', '>=', $filter['harga_min']))
            ->when(isset($filter['harga_max']), fn ($q) => $q->where('harga', '<=', $filter['harga_max']))
            ->when(! empty($filter['stok_tersedia']), fn ($q) => $q->tersedia())
            ->when(! empty($filter['cari']), fn ($q) => $q->whereLike('nama', '%' . $filter['cari'] . '%'));

        match ($urut) {
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            'terbaru'  => $query->latest(),
            default    => $query->orderByDesc('best')->orderByDesc('terjual'),
        };

        $produk = $query->orderBy('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Product $p) => $this->toCard($p) + [
                'stok'    => $p->stok,
                'terjual' => $p->terjual_label,
            ]);

        $kategori = Category::withCount('products')->orderBy('id')->get()
            ->map(fn (Category $c) => [
                'nama'   => $c->nama,
                'jumlah' => $c->products_count,
                'cek'    => in_array($c->nama, $dipilih, true),
            ]);

        return view('pages.user.katalog', [
            'produk'    => $produk,
            'kategori'  => $kategori,
            'urutan'    => self::URUTAN,
            'urutAktif' => $urut,
        ]);
    }

    /**
     * Detail produk berdasarkan slug.
     */
    public function show(string $slug)
    {
        $p = Product::with(['category', 'images'])->where('slug', $slug)->firstOrFail();

        $produk = [
            'id'          => $p->id,
            'nama'        => $p->nama,
            'kategori'    => $p->category->nama,
            'harga'       => $p->harga,
            'satuan'      => $p->satuan,
            'stok'        => $p->stok,
            'terjual'     => $p->terjual_label,
            'best'        => $p->best,
            'deskripsi'   => $p->deskripsi,
            // Foto utama + foto tambahan, maks. 4
            'foto'        => collect([$p->gambar])->merge($p->images->pluck('path'))->filter()->take(4)->values()->all(),
            'warna'       => $p->warna ?? [],
            'spesifikasi' => $p->spesifikasi ?? [],
        ];

        // "Sering dibeli bersama": produk sekategori, dilengkapi best seller kalau kurang dari 4
        $terkait = Product::where('category_id', $p->category_id)
            ->whereKeyNot($p->id)
            ->orderByDesc('terjual')
            ->take(4)
            ->get();

        if ($terkait->count() < 4) {
            $terkait = $terkait->merge(
                Product::whereKeyNot($terkait->pluck('id')->push($p->id))
                    ->orderByDesc('best')
                    ->orderByDesc('terjual')
                    ->take(4 - $terkait->count())
                    ->get()
            );
        }

        $terkait = $terkait->map(fn (Product $t) => [
            'id'     => $t->id,
            'nama'   => $t->nama,
            'harga'  => $t->harga,
            'gambar' => $t->gambar,
            'slug'   => $t->slug,
        ]);

        return view('pages.user.detail-produk', compact('produk', 'terkait'));
    }

    /**
     * Stok terbaru untuk produk yang sedang tampil di layar (dipanggil berkala oleh browser).
     * GET /stok?id[]=1&id[]=2 → {"1": 96, "2": 0}
     */
    public function stok(Request $request)
    {
        $ids = collect($request->input('id', []))
            ->filter(fn ($id) => ctype_digit((string) $id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->take(100);

        $stok = $ids->isEmpty() ? [] : Product::whereIn('id', $ids)->pluck('stok', 'id');

        return response()->json($stok)->header('Cache-Control', 'no-store');
    }

    /**
     * Field yang dipakai komponen <x-product-card>.
     */
    private function toCard(Product $p): array
    {
        return [
            'id'       => $p->id,
            'nama'     => $p->nama,
            'kategori' => $p->category->nama,
            'harga'    => $p->harga,
            'gambar'   => $p->gambar,
            'best'     => $p->best,
            'slug'     => $p->slug,
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Daftar kategori + jumlah produk + form tambah/edit.
     */
    public function index()
    {
        $kategori = Category::withCount('products')->orderBy('id')->get()->map(fn (Category $k) => [
            'id'       => $k->id,
            'nama'     => $k->nama,
            'kode'     => $k->kode,
            'keywords' => $k->keywords ?? '',
            'jumlah'   => $k->products_count,
        ]);

        return view('pages.admin.kategori', ['kategori' => $kategori]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        Category::create($data + ['slug' => $this->slugUnik($data['nama'])]);

        return redirect()->route('admin.kategori')->with('success', 'Kategori ' . $data['nama'] . ' ditambahkan');
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);

        // Kode dipakai sebagai awalan SKU produk (mis. AT-001), jadi dikunci kalau sudah ada produknya
        if ($data['kode'] !== $category->kode && $category->products()->exists()) {
            return back()->withErrors(['kode' => 'Kode tidak bisa diubah karena sudah dipakai SKU produk.'])->withInput();
        }

        if ($data['nama'] !== $category->nama) {
            $data['slug'] = $this->slugUnik($data['nama'], $category->id);
        }

        $category->update($data);

        return redirect()->route('admin.kategori')->with('success', 'Kategori ' . $category->nama . ' disimpan');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori ' . $category->nama . ' masih punya produk. Pindahkan atau hapus produknya dulu.');
        }

        $category->delete();

        return redirect()->route('admin.kategori')->with('success', 'Kategori ' . $category->nama . ' dihapus');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['kode' => Str::upper(trim((string) $request->input('kode')))]);

        $data = $request->validate([
            'nama'     => ['required', 'string', 'max:50', Rule::unique('categories', 'nama')->ignore($category)],
            'kode'     => ['required', 'regex:/^[A-Z]{2,5}$/', Rule::unique('categories', 'kode')->ignore($category)],
            'keywords' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique'   => 'Nama kategori sudah ada.',
            'kode.required' => 'Kode kategori wajib diisi.',
            'kode.regex'    => 'Kode berupa 2–5 huruf, mis. AT.',
            'kode.unique'   => 'Kode kategori sudah dipakai.',
        ]);

        // Rapikan kata kunci chatbot: "Pulpen, bolpen ,PENA" → "pulpen,bolpen,pena"
        $data['keywords'] = collect(explode(',', (string) ($data['keywords'] ?? '')))
            ->map(fn ($k) => Str::lower(trim($k)))
            ->filter()->unique()->implode(',') ?: null;

        return $data;
    }

    private function slugUnik(string $nama, ?int $kecuali = null): string
    {
        $base = Str::slug($nama) ?: 'kategori';
        $slug = $base;

        for ($i = 2; Category::where('slug', $slug)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\PrintJob;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CartController extends Controller
{
    /**
     * Halaman keranjang: produk + pesanan cetak milik pengguna.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $items = $user->cartItems()->with('product')->oldest()->get()->map(fn (CartItem $c) => [
            'id'     => $c->id,
            'product_id' => $c->product_id,
            'nama'   => $c->product->nama,
            'varian' => $c->warna ? 'Warna ' . $c->warna : 'Per ' . $c->product->satuan,
            'harga'  => $c->product->harga,
            'qty'    => $c->qty,
            'stok'   => $c->product->stok,
            'gambar' => $c->product->gambar,
        ]);

        $cetak = $user->printJobs()->diKeranjang()->oldest()->get()->map(fn (PrintJob $p) => [
            'id'     => $p->id,
            'file'   => $p->file_nama,
            'detail' => $p->detail,
            'harga'  => $p->harga,
        ]);

        return view('pages.user.keranjang', [
            'items'         => $items,
            'cetak'         => $cetak,
            'terverifikasi' => $user->hasVerifiedEmail(),
            'email'         => $user->email_samaran,
        ]);
    }

    /**
     * Tambah produk ke keranjang (dari katalog, detail produk, atau chatbot).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'qty'        => ['nullable', 'integer', 'min:1', 'max:999'],
            'warna'      => ['nullable', 'string', 'max:50'],
            'sumber'     => ['nullable', 'in:web,chatbot'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $qty = $data['qty'] ?? 1;

        // Produk berwarna: warna wajib salah satu pilihan; produk tanpa warna: abaikan
        $pilihanWarna = collect($product->warna ?? [])->pluck('nama');
        $warna = $pilihanWarna->isEmpty() ? null : ($data['warna'] ?? $pilihanWarna->first());

        if ($warna !== null && ! $pilihanWarna->contains($warna)) {
            return $this->gagal($request, 'Pilihan warna tidak tersedia.');
        }

        $item = $request->user()->cartItems()->firstOrNew([
            'product_id' => $product->id,
            'warna'      => $warna,
        ]);
        $qtyBaru = ($item->exists ? $item->qty : 0) + $qty;

        if ($product->stok < 1) {
            return $this->gagal($request, $product->nama . ' sedang habis.');
        }
        if ($qtyBaru > $product->stok) {
            return $this->gagal($request, 'Stok ' . $product->nama . ' hanya ' . $product->stok . '.');
        }

        $item->qty = $qtyBaru;
        // Sekali pernah ditambahkan lewat chatbot, item dihitung dari chatbot
        if (($data['sumber'] ?? 'web') === 'chatbot' || ! $item->exists) {
            $item->sumber = $data['sumber'] ?? 'web';
        }
        $item->save();

        $pesan = $product->nama . ' ditambahkan ke keranjang';

        if ($request->wantsJson()) {
            return response()->json(['pesan' => $pesan, 'jumlah' => $request->user()->jumlahKeranjang()]);
        }

        if ($request->input('aksi') === 'beli') {
            return redirect()->route('checkout');
        }

        return back()->with('success', $pesan);
    }

    /**
     * Ubah jumlah (dipanggil via fetch dari halaman keranjang).
     */
    public function update(Request $request, CartItem $cartItem)
    {
        $this->pastikanMilik($request, $cartItem->user_id);

        $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:' . max(1, $cartItem->product->stok)],
        ], [
            'qty.max' => 'Stok ' . $cartItem->product->nama . ' hanya ' . $cartItem->product->stok . '.',
        ]);

        $cartItem->update(['qty' => (int) $request->input('qty')]);

        return response()->json([
            'qty'      => $cartItem->qty,
            'subtotal' => $cartItem->subtotal,
            'jumlah'   => $request->user()->jumlahKeranjang(),
        ]);
    }

    /**
     * Hapus produk dari keranjang.
     */
    public function destroy(Request $request, CartItem $cartItem)
    {
        $this->pastikanMilik($request, $cartItem->user_id);
        $cartItem->delete();

        return $request->wantsJson()
            ? response()->json(['jumlah' => $request->user()->jumlahKeranjang()])
            : back()->with('success', 'Produk dihapus dari keranjang');
    }

    /**
     * Hapus pesanan cetak yang belum di-checkout (file ikut dihapus).
     */
    public function destroyCetak(Request $request, PrintJob $printJob)
    {
        $this->pastikanMilik($request, $printJob->user_id);
        abort_if($printJob->order_id !== null, 404);

        Storage::disk('local')->delete($printJob->file_path);
        $printJob->delete();

        return back()->with('success', 'Pesanan cetak dihapus dari keranjang');
    }

    /**
     * Keranjang orang lain dianggap tidak ada (404), bukan 403, supaya ID tidak bisa ditebak.
     */
    private function pastikanMilik(Request $request, int $userId): void
    {
        abort_if($userId !== $request->user()->id, 404);
    }

    private function gagal(Request $request, string $pesan)
    {
        return $request->wantsJson()
            ? response()->json(['pesan' => $pesan, 'message' => $pesan], 422)
            : back()->with('error', $pesan);
    }
}

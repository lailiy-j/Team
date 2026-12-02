<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    /**
     * Halaman checkout: data pemesan, QRIS toko, rincian pesanan.
     */
    public function create(Request $request)
    {
        $user = $request->user();
        $produk = $user->cartItems()->with('product')->oldest()->get();
        $cetak = $user->printJobs()->diKeranjang()->oldest()->get();

        if ($produk->isEmpty() && $cetak->isEmpty()) {
            return redirect()->route('keranjang')->with('error', 'Keranjang masih kosong.');
        }

        $rincian = $produk->map(fn (CartItem $c) => [
            'nama'  => $c->product->nama . ($c->warna ? ' (' . $c->warna . ')' : '') . ' × ' . $c->qty,
            'harga' => $c->subtotal,
        ])->concat($cetak->map(fn (PrintJob $p) => [
            'nama'  => 'Cetak · ' . $p->file_nama,
            'harga' => $p->harga,
            'ket'   => $p->jumlah_halaman . ' hal × ' . $p->salinan . ' salinan',
        ]))->all();

        return view('pages.user.pembayaran', [
            'rincian'  => $rincian,
            'total'    => array_sum(array_column($rincian, 'harga')),
            'pemesan'  => ['nama' => $user->name, 'whatsapp' => $user->whatsapp],
            'qrisToko' => Setting::qrisToko(),
        ]);
    }

    /**
     * Kirim bukti pembayaran → buat pesanan berstatus "Menunggu Verifikasi".
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'     => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'catatan'  => ['nullable', 'string', 'max:255'],
            'bukti'    => ['required', 'image', 'max:5120'], // 5 MB
        ], [
            'nama.required'     => 'Nama wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex'    => 'Nomor WhatsApp tidak valid (contoh: 081234567890).',
            'bukti.required'    => 'Unggah bukti pembayaran QRIS.',
            'bukti.image'       => 'Bukti pembayaran harus berupa gambar (JPG/PNG).',
            'bukti.max'         => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $user = $request->user();
        $buktiPath = $request->file('bukti')->store('bukti', 'local'); // private

        try {
            $order = DB::transaction(function () use ($user, $data, $buktiPath) {
                $produk = $user->cartItems()->get();
                $cetak = $user->printJobs()->diKeranjang()->get();

                if ($produk->isEmpty() && $cetak->isEmpty()) {
                    throw ValidationException::withMessages(['keranjang' => 'Keranjang masih kosong.']);
                }

                // Kunci baris produk supaya stok tidak berubah selama checkout
                $daftarProduk = Product::whereIn('id', $produk->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

                foreach ($produk as $item) {
                    $p = $daftarProduk[$item->product_id];
                    if ($item->qty > $p->stok) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Stok ' . $p->nama . ' tinggal ' . $p->stok . '. Ubah jumlah di keranjang.',
                        ]);
                    }

                    // Pilihan warna bisa diubah admin setelah produk masuk keranjang
                    $pilihanWarna = collect($p->warna ?? [])->pluck('nama');
                    if ($pilihanWarna->isEmpty()) {
                        $item->warna = null; // produk tidak lagi punya varian warna
                    } elseif (! $pilihanWarna->contains($item->warna)) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Warna ' . ($item->warna ?: '-') . ' untuk ' . $p->nama . ' sudah tidak tersedia. Hapus dari keranjang lalu pilih warna lain.',
                        ]);
                    }
                }

                // Pesanan dihitung dari chatbot kalau ada item yang dimasukkan lewat chatbot
                $dariChatbot = $produk->contains('sumber', 'chatbot') || $cetak->contains('sumber', 'chatbot');

                $order = new Order([
                    'user_id'    => $user->id,
                    'nama'       => $data['nama'],
                    'whatsapp'   => $data['whatsapp'],
                    'catatan'    => $data['catatan'] ?? null,
                    'sumber'     => $dariChatbot ? 'chatbot' : 'web',
                    'bukti_path' => $buktiPath,
                ]);
                $order->status = Order::MENUNGGU;
                $order->total = 0;
                $order->save();

                // Total dihitung ulang dari harga di database, bukan dari angka di browser
                $total = 0;
                foreach ($produk as $item) {
                    $p = $daftarProduk[$item->product_id];
                    $subtotal = $p->harga * $item->qty;
                    $total += $subtotal;

                    $order->items()->create([
                        'product_id' => $p->id,
                        'nama'       => $p->nama,
                        'warna'      => $item->warna,
                        'harga'      => $p->harga,
                        'qty'        => $item->qty,
                        'subtotal'   => $subtotal,
                    ]);
                    // Stok belum dipotong di sini: baru berkurang saat admin memverifikasi pembayaran
                }

                foreach ($cetak as $job) {
                    $job->hitungHarga(); // pakai tarif terbaru
                    $job->order_id = $order->id;
                    $job->save();
                    $total += $job->harga;
                }

                $order->total = $total;
                $order->save();

                $user->cartItems()->delete();

                // Simpan WhatsApp ke profil kalau belum diisi
                if (! $user->whatsapp) {
                    $user->update(['whatsapp' => $data['whatsapp']]);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($buktiPath);

            if ($e instanceof ValidationException) {
                return redirect()->route('keranjang')->with('error', collect($e->errors())->flatten()->first());
            }

            throw $e;
        }

        return redirect()->route('nota', $order)->with('success', 'Bukti pembayaran terkirim');
    }

    /**
     * Pesanan ditolak → pelanggan mengunggah ulang bukti pembayaran.
     * Isi pesanan (produk & file cetak) tetap, status kembali "Menunggu Verifikasi".
     */
    public function unggahUlang(Request $request, Order $order)
    {
        // Pesanan orang lain dianggap tidak ada
        abort_unless($order->user_id === $request->user()->id, 404);

        $request->validate([
            'bukti' => ['required', 'image', 'max:5120'], // 5 MB
        ], [
            'bukti.required' => 'Unggah bukti pembayaran QRIS.',
            'bukti.image'    => 'Bukti pembayaran harus berupa gambar (JPG/PNG).',
            'bukti.max'      => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $buktiBaru = $request->file('bukti')->store('bukti', 'local');

        $buktiLama = DB::transaction(function () use ($order, $buktiBaru) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($order->status !== Order::DITOLAK) {
                return null;
            }

            $lama = $order->bukti_path;
            $order->bukti_path = $buktiBaru;
            $order->status = Order::MENUNGGU;
            $order->alasan_tolak = null;
            $order->save();

            return $lama;
        });

        if ($buktiLama === null) {
            Storage::disk('local')->delete($buktiBaru);

            return redirect()->route('nota', $order)->with('error', 'Bukti hanya bisa diunggah ulang untuk pesanan yang ditolak.');
        }

        Storage::disk('local')->delete($buktiLama);

        return redirect()->route('nota', $order)->with('success', 'Bukti pembayaran baru terkirim');
    }
}

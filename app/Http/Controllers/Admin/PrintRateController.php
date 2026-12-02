<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrintJob;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrintRateController extends Controller
{
    /**
     * Form tarif cetak per halaman (dipakai Layanan Cetak & chatbot).
     */
    public function edit()
    {
        return view('pages.admin.tarif-cetak', [
            'tarif' => Setting::tarifCetak(),
            'jenis' => PrintJob::JENIS,
            'qris'  => Setting::qrisToko(),
        ]);
    }

    /**
     * Ganti gambar QRIS toko yang tampil di halaman checkout.
     */
    public function updateQris(Request $request)
    {
        // Error bag terpisah supaya pesan error tidak muncul di form tarif
        $request->validateWithBag('qris', [
            'qris' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'qris.required' => 'Pilih gambar QRIS toko.',
            'qris.image'    => 'File QRIS harus berupa gambar.',
            'qris.mimes'    => 'Gambar QRIS harus PNG, JPG, atau WEBP.',
            'qris.max'      => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);

        $lama = Setting::nilai('qris_toko');
        $baru = $request->file('qris')->store('qris', 'public');

        Setting::updateOrCreate(['key' => 'qris_toko'], ['value' => $baru]);

        if ($lama && $lama !== $baru) {
            Storage::disk('public')->delete($lama);
        }

        return back()->with('success', 'Gambar QRIS toko diperbarui');
    }

    /**
     * Simpan tarif baru. Berlaku untuk pengajuan cetak berikutnya;
     * cetak yang masih di keranjang ikut dihitung ulang saat checkout.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'bw'    => ['required', 'integer', 'min:0', 'max:100000'],
            'warna' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'bw.required'    => 'Tarif hitam-putih wajib diisi.',
            'warna.required' => 'Tarif berwarna wajib diisi.',
            '*.integer'      => 'Tarif harus berupa angka (rupiah, tanpa titik).',
            '*.min'          => 'Tarif tidak boleh negatif.',
            '*.max'          => 'Tarif maksimal Rp100.000 per halaman.',
        ]);

        Setting::updateOrCreate(['key' => 'tarif_cetak_bw'], ['value' => (string) $data['bw']]);
        Setting::updateOrCreate(['key' => 'tarif_cetak_warna'], ['value' => (string) $data['warna']]);

        return back()->with('success', 'Tarif cetak disimpan');
    }
}

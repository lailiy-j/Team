<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrintJob;
use App\Models\Setting;
use Illuminate\Http\Request;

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
        ]);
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

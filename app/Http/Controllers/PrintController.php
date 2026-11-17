<?php

namespace App\Http\Controllers;

use App\Models\PrintJob;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrintController extends Controller
{
    /**
     * Form layanan cetak (tarif dari pengaturan toko).
     */
    public function create()
    {
        $tarif = collect(Setting::tarifCetak())->map(fn (int $harga, string $kode) => [
            'label' => PrintJob::JENIS[$kode],
            'harga' => $harga,
        ])->all();

        return view('pages.user.form-cetak', [
            'tarif'  => $tarif,
            'ukuran' => PrintJob::UKURAN,
        ]);
    }

    /**
     * Simpan file + detail cetak, masukkan ke keranjang. Harga dihitung di server.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'dokumen' => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png', 'max:20480'], // 20 MB
            'jenis'   => ['required', Rule::in(array_keys(PrintJob::JENIS))],
            'ukuran'  => ['required', Rule::in(PrintJob::UKURAN)],
            'halaman' => ['required', 'string', 'max:100', 'regex:' . PrintJob::POLA_HALAMAN],
            'salinan' => ['required', 'integer', 'min:1', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'dokumen.required' => 'Unggah dokumen yang mau dicetak.',
            'dokumen.mimes'    => 'File harus PDF, DOCX, JPG, atau PNG.',
            'dokumen.max'      => 'Ukuran file maksimal 20 MB.',
            'halaman.required' => 'Isi halaman yang dicetak, mis. 1-24.',
            'halaman.regex'    => 'Format halaman tidak valid. Contoh: 1-5, 8, 11-13',
            'salinan.min'      => 'Jumlah salinan minimal 1.',
            'salinan.max'      => 'Jumlah salinan maksimal 100.',
        ]);

        if (PrintJob::hitungHalaman($data['halaman']) > 2000) {
            return back()->withErrors(['halaman' => 'Maksimal 2.000 halaman per pengajuan.'])->withInput();
        }

        $file = $request->file('dokumen');

        $job = new PrintJob([
            'user_id'   => $request->user()->id,
            'file_path' => $file->store('cetak', 'local'), // private, hanya bisa diunduh admin & pemilik
            'file_nama' => $file->getClientOriginalName(),
            'jenis'     => $data['jenis'],
            'ukuran'    => $data['ukuran'],
            'halaman'   => $data['halaman'],
            'salinan'   => $data['salinan'],
            'catatan'   => $data['catatan'] ?? null,
        ]);
        $job->hitungHarga();
        $job->save();

        if ($request->input('aksi') === 'bayar') {
            return redirect()->route('checkout');
        }

        return redirect()->route('keranjang')->with('success', 'Pesanan cetak ditambahkan ke keranjang');
    }
}

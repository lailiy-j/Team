<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    /**
     * Halaman akun pelanggan: pesanan saya + pengaturan akun.
     */
    public function index(Request $request)
    {
        $u = $request->user();

        $user = [
            'nama'     => $u->name,
            'inisial'  => $u->inisial,
            'email'    => $u->email_samaran,
            'hp'       => $u->whatsapp ?: 'No. WhatsApp belum diisi',
            // nilai asli untuk form pengaturan
            'email_asli' => $u->email,
            'whatsapp'   => $u->whatsapp,
            'notif_wa'   => $u->notif_wa,
            'terverifikasi' => $u->hasVerifiedEmail(),
        ];

        $pesanan = $u->orders()->with(['items', 'printJobs'])->latest('id')->get();

        $statistik = [
            ['label' => 'Pesanan aktif', 'nilai' => $pesanan->whereIn('status', [Order::MENUNGGU, Order::DIPROSES, Order::SIAP])->count(), 'warna' => 'text-navy'],
            ['label' => 'Siap diambil',  'nilai' => $pesanan->where('status', Order::SIAP)->count(), 'warna' => 'text-success'],
            ['label' => 'Total pesanan', 'nilai' => $pesanan->count(), 'warna' => 'text-navy'],
        ];

        // Pesanan terbaru yang masih berjalan (kalau tidak ada, yang paling baru)
        $o = $pesanan->first(fn (Order $o) => in_array($o->status, [Order::MENUNGGU, Order::DIPROSES, Order::SIAP], true))
            ?? $pesanan->first();

        $terbaru = $o ? [
            'order_id' => $o->kode ?? 'Menunggu verifikasi',
            'status'   => $o->tahap,
            'pesan'    => match ($o->status) {
                Order::MENUNGGU => 'Admin sedang memverifikasi bukti pembayaranmu. Order ID terbit setelah terverifikasi.',
                Order::DIPROSES => 'Toko sedang menyiapkan ' . $o->ringkasan . '. Kamu akan dikabari saat siap diambil.',
                Order::SIAP     => 'Pesanan siap diambil! Tunjukkan Order ID ' . $o->kode . ' ke kasir.',
                Order::SELESAI  => 'Pesanan sudah diambil. Terima kasih sudah berbelanja!',
                Order::DITOLAK  => 'Pembayaran ditolak: ' . $o->alasan_tolak,
                default         => '',
            },
            'url'      => route('nota', $o),
        ] : null;

        $riwayat = $pesanan->map(fn (Order $o) => [
            'id'      => $o->kode ?? '—',
            'tanggal' => $o->created_at->locale('id')->isoFormat('D MMM Y'),
            'isi'     => $o->ringkasan,
            'total'   => $o->total,
            'status'  => $o->status_label,
            'url'     => route('nota', $o),
        ])->all();

        return view('pages.user.dashboard', compact('user', 'statistik', 'terbaru', 'riwayat'));
    }

    /**
     * Simpan data profil (nama, email, WhatsApp).
     */
    public function updateProfil(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('profil', [
            'nama'     => ['required', 'string', 'max:100'],
            'email'    => ['required', User::emailRule(), 'max:255', Rule::unique('users')->ignore($user->id)],
            'whatsapp' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'nama.required'     => 'Nama wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Email tidak valid atau domainnya tidak ditemukan. Gunakan email asli.',
            'email.unique'      => 'Email sudah dipakai akun lain.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex'    => 'Nomor WhatsApp tidak valid (contoh: 081234567890).',
        ]);

        $emailBerubah = $data['email'] !== $user->email;

        $user->fill([
            'name'     => $data['nama'],
            'email'    => $data['email'],
            'whatsapp' => $data['whatsapp'],
        ]);

        // Email baru harus diverifikasi ulang
        if ($emailBerubah) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailBerubah) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->to(route('akun') . '#pengaturan')
            ->with('success', $emailBerubah ? 'Profil disimpan. Cek email baru untuk verifikasi.' : 'Profil berhasil disimpan');
    }

    /**
     * Ubah kata sandi (wajib isi kata sandi lama).
     */
    public function updateSandi(Request $request)
    {
        $data = $request->validateWithBag('sandi', [
            'sandi_lama'       => ['required', 'current_password'],
            'sandi_baru'       => ['required', Password::min(8)->letters()->numbers(), 'different:sandi_lama'],
            'sandi_konfirmasi' => ['required', 'same:sandi_baru'],
        ], [
            'sandi_lama.required'        => 'Kata sandi lama wajib diisi.',
            'sandi_lama.current_password' => 'Kata sandi lama salah.',
            'sandi_baru.required'        => 'Kata sandi baru wajib diisi.',
            'sandi_baru.min'             => 'Kata sandi baru minimal 8 karakter.',
            'sandi_baru.letters'         => 'Kata sandi baru harus mengandung huruf.',
            'sandi_baru.numbers'         => 'Kata sandi baru harus mengandung angka.',
            'sandi_baru.different'       => 'Kata sandi baru harus berbeda dari yang lama.',
            'sandi_konfirmasi.required'  => 'Ulangi kata sandi baru.',
            'sandi_konfirmasi.same'      => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $request->user()->update(['password' => $data['sandi_baru']]);

        return redirect()->to(route('akun') . '#pengaturan')->with('success', 'Kata sandi berhasil diubah');
    }

    /**
     * Nyalakan / matikan notifikasi WhatsApp.
     */
    public function updateNotifikasi(Request $request)
    {
        $request->user()->update(['notif_wa' => $request->boolean('notif_wa')]);

        return redirect()->to(route('akun') . '#pengaturan')
            ->with('success', $request->boolean('notif_wa') ? 'Notifikasi WhatsApp aktif' : 'Notifikasi WhatsApp nonaktif');
    }
}

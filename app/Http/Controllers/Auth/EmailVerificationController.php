<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    /**
     * Dibuka saat pengguna yang belum verifikasi mencoba ke halaman yang butuh verifikasi (mis. checkout).
     */
    public function notice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('akun'));
        }

        // Dari tombol Checkout → tetap di keranjang supaya pelanggan langsung melihat penjelasannya
        $tujuan = $request->user()->jumlahKeranjang() > 0 ? 'keranjang' : 'akun';

        return redirect()->route($tujuan)
            ->with('error', 'Verifikasi email dulu sebelum checkout. Cek email kamu atau kirim ulang link verifikasi.');
    }

    /**
     * Link dari email verifikasi (URL bertanda tangan, berlaku 60 menit).
     */
    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('akun')->with('success', 'Email berhasil diverifikasi');
    }

    /**
     * Kirim ulang link verifikasi.
     */
    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return back()->with('success', 'Email sudah terverifikasi');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Link verifikasi sudah dikirim ulang ke email kamu');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Show customer login form.
     */
    public function showLogin()
    {
        return view('pages.user.sign-in');
    }

    /**
     * Handle customer login request.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // Limit to 5 attempts per minute per email + IP
        $throttleKey = 'login|' . Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam ' . RateLimiter::availableIn($throttleKey) . ' detik.',
            ])->withInput($request->only('email'));
        }

        if (! Auth::attempt($request->only('email', 'password'), true)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'email' => 'Email atau kata sandi salah. Silakan coba lagi.',
            ])->withInput($request->only('email'));
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('akun'));
    }

    /**
     * Show registration form.
     */
    public function showRegister()
    {
        return view('pages.user.sign-up');
    }

    /**
     * Register a new customer account and log them in.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', User::emailRule(), 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Email tidak valid atau domainnya tidak ditemukan. Gunakan email asli.',
            'email.unique'       => 'Email sudah terdaftar. Silakan login.',
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.letters'   => 'Kata sandi harus mengandung huruf.',
            'password.numbers'   => 'Kata sandi harus mengandung angka.',
        ]);

        // Form daftar hanya berisi email; nama awal diambil dari email dan bisa diubah di Pengaturan Akun
        $user = User::create([
            'name'     => Str::of($data['email'])->before('@')->replace(['.', '_', '-'], ' ')->title(),
            'email'    => $data['email'],
            'password' => $data['password'],
        ]);

        event(new Registered($user)); // kirim email berisi link verifikasi

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('akun')
            ->with('success', 'Akun berhasil dibuat. Cek email untuk verifikasi.');
    }

    /**
     * Logout customer.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}

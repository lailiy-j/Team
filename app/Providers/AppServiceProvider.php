<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Email reset kata sandi dalam Bahasa Indonesia
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);

            return (new MailMessage)
                ->subject('Buat Kata Sandi Baru · Teman Abadi Makmur')
                ->greeting('Halo, ' . $notifiable->name . '!')
                ->line('Kami menerima permintaan untuk membuat kata sandi baru untuk akunmu.')
                ->action('Buat Kata Sandi Baru', $url)
                ->line('Link ini berlaku selama ' . config('auth.passwords.users.expire') . ' menit.')
                ->line('Kalau kamu tidak meminta ini, abaikan saja email ini. Kata sandimu tidak akan berubah.')
                ->salutation('Salam, Teman Abadi Makmur');
        });

        // Email verifikasi alamat email dalam Bahasa Indonesia
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new MailMessage)
                ->subject('Verifikasi Email · Teman Abadi Makmur')
                ->greeting('Halo, ' . $notifiable->name . '!')
                ->line('Terima kasih sudah mendaftar. Klik tombol di bawah untuk memastikan email ini milikmu.')
                ->action('Verifikasi Email', $url)
                ->line('Link ini berlaku selama 60 menit. Setelah terverifikasi, kamu bisa checkout pesanan.')
                ->line('Kalau kamu tidak merasa mendaftar, abaikan saja email ini.')
                ->salutation('Salam, Teman Abadi Makmur');
        });
    }
}

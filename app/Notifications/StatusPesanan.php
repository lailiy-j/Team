<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke pelanggan saat status pesanan berubah:
 * diverifikasi (Order ID terbit), ditolak, atau siap diambil.
 */
class StatusPesanan extends Notification
{
    public const DIVERIFIKASI = 'diverifikasi';
    public const DITOLAK = 'ditolak';
    public const SIAP = 'siap';

    public function __construct(public Order $order, public string $jenis)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;
        $total = 'Rp' . number_format($o->total, 0, ',', '.');
        $pesan = (new MailMessage)
            ->greeting('Halo, ' . $o->nama . '!')
            ->salutation('Salam, Teman Abadi Makmur');

        return match ($this->jenis) {
            self::DIVERIFIKASI => $pesan
                ->subject('Pembayaran Terverifikasi · Order ID ' . $o->kode)
                ->line('Pembayaran pesananmu sebesar ' . $total . ' sudah kami terima.')
                ->line('Order ID: **' . $o->kode . '**')
                ->line('Pesanan sedang kami siapkan. Kami kabari lagi begitu pesanan siap diambil.')
                ->action('Lihat Nota', route('nota', $o)),

            self::DITOLAK => $pesan
                ->subject('Bukti Pembayaran Ditolak · Teman Abadi Makmur')
                ->line('Maaf, bukti pembayaran untuk pesanan sebesar ' . $total . ' belum bisa kami terima.')
                ->line('Alasan: ' . $o->alasan_tolak)
                ->line('Kamu bisa mengunggah ulang bukti pembayaran yang benar dari halaman nota.')
                ->action('Unggah Ulang Bukti', route('nota', $o)),

            self::SIAP => $pesan
                ->subject('Pesanan Siap Diambil · Order ID ' . $o->kode)
                ->line('Pesananmu sudah siap diambil di toko.')
                ->line('Tunjukkan Order ID **' . $o->kode . '** (atau QR di nota) ke kasir.')
                ->line('Alamat: ' . config('app.alamat_toko') . ' · ' . config('app.jam_toko'))
                ->action('Lihat Nota', route('nota', $o)),
        };
    }
}

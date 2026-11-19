<?php

namespace App\Services\Chatbot;

use App\Enums\Intent;
use App\Models\ChatSession;
use App\Models\PrintJob;
use App\Models\Setting;

/**
 * Alur formulir cetak di dalam chatbot — SDD M-04 PrintFormFlow, FR-22.
 *
 * 1. start()    : chatbot menampilkan kartu formulir (unggah berkas, jenis, ukuran, halaman, salinan, catatan).
 * 2. Pelanggan mengirim formulir LANGSUNG ke endpoint layanan cetak (POST /layanan-cetak)
 *                — sama dengan formulir di halaman Layanan Cetak, jadi validasi, penyimpanan
 *                  berkas, dan perhitungan harga tetap di satu tempat (PrintController).
 * 3. complete() : setelah berhasil, frontend memberi tahu chatbot → percakapan dilanjutkan.
 *
 * State tersimpan di chat_sessions.form_state.
 */
class PrintFormFlow
{
    public function start(ChatSession $session, bool $isLoggedIn): ChatReply
    {
        $urls = config('chatbot.urls');

        // SRS: pengajuan cetak wajib login
        if (! $isLoggedIn) {
            return new ChatReply(
                text: config('chatbot.templates.PRINT_LOGIN'),
                intent: Intent::PRINT_FORM,
                action: ['label' => 'Masuk / Daftar', 'url' => url($urls['login'])],
            );
        }

        $session->update(['form_state' => ['flow' => 'print', 'step' => 'form_shown', 'at' => now()->toIso8601String()]]);

        return new ChatReply(
            text: config('chatbot.templates.PRINT_START'),
            intent: Intent::PRINT_FORM,
            form: [
                'type'        => 'print',
                'submit_url'  => url($urls['print_store']),
                'accept'      => config('chatbot.print.accept'),
                'max_size_mb' => (int) config('chatbot.print.max_size_mb'),
                'rates'       => $this->rates(),
                'sizes'       => PrintJob::UKURAN,
            ],
        );
    }

    public function complete(ChatSession $session, ?int $estimate = null): ChatReply
    {
        $session->update(['form_state' => ['flow' => 'print', 'step' => 'submitted', 'at' => now()->toIso8601String()]]);

        $estimasi = $estimate ? ' (Rp'.number_format($estimate, 0, ',', '.').')' : '';

        return new ChatReply(
            text: str_replace(':estimasi', $estimasi, config('chatbot.templates.PRINT_DONE')),
            intent: Intent::PRINT_FORM,
            action: ['label' => 'Checkout →', 'url' => url(config('chatbot.urls.checkout'))],
        );
    }

    public function cancel(ChatSession $session): void
    {
        $session->update(['form_state' => null]);
    }

    /**
     * Tarif per halaman dari pengaturan toko (tabel settings) — sama dengan halaman Layanan Cetak.
     * 'id' = kode jenis cetak yang dikirim ke server (bw / warna).
     */
    public function rates(): array
    {
        return collect(Setting::tarifCetak())
            ->map(fn (int $harga, string $kode) => [
                'id'             => $kode,
                'name'           => PrintJob::JENIS[$kode],
                'price_per_page' => $harga,
            ])
            ->values()
            ->all();
    }
}

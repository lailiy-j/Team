<?php

namespace App\Enums;

/**
 * Maksud (intent) pesan pengguna — SDD M-04 & Lampiran 9.4.
 * GREETING adalah tambahan kecil supaya sapaan tidak perlu dikirim ke LLM (hemat kuota).
 */
enum Intent: string
{
    case CHEAP = 'CHEAP';
    case EXPENSIVE = 'EXPENSIVE';
    case BEST_SELLER = 'BEST_SELLER';
    case PRINT_FORM = 'PRINT_FORM';
    case ORDER_HELP = 'ORDER_HELP';
    case GREETING = 'GREETING';
    case DOCUMENT_SEARCH = 'DOCUMENT_SEARCH';   // cari barang dari dokumen yang dilampirkan (📎)
    case UNKNOWN = 'UNKNOWN';

    /** Intent yang dijawab dengan daftar produk. */
    public function isRecommendation(): bool
    {
        return in_array($this, [self::CHEAP, self::EXPENSIVE, self::BEST_SELLER], true);
    }
}

<?php

namespace App\Services\Chatbot;

use App\Enums\Intent;

/**
 * Deteksi maksud (intent) berbasis aturan & kata kunci — SDD M-04 langkah (1)–(2).
 *
 * Kelas ini sengaja tidak memakai database/Laravel supaya mudah diuji (tests/Unit).
 * Kamus kata kunci datang dari config/chatbot.php, daftar kategori dari tabel categories.
 */
class IntentMatcher
{
    /**
     * @param array<string, string[]> $intents   ['CHEAP' => ['murah', ...], ...] — urutan = prioritas
     * @param array<string, string>   $synonyms  ['best seller' => 'laris', ...]
     */
    private array $intents;
    private array $synonyms;
    private int $fuzzyMinLength;

    /**
     * Tanpa argumen → otomatis memakai config/chatbot.php (dipanggil container Laravel).
     * Dengan argumen → dipakai di unit test.
     */
    public function __construct(?array $intents = null, ?array $synonyms = null, ?int $fuzzyMinLength = null)
    {
        $this->intents = $intents ?? config('chatbot.intents', []);
        $this->synonyms = $synonyms ?? config('chatbot.synonyms', []);
        $this->fuzzyMinLength = $fuzzyMinLength ?? (int) config('chatbot.fuzzy_min_length', 5);

        // Normalisasi kamus sekali saja
        $this->intents = array_map(
            fn (array $words) => array_values(array_filter(array_map([$this, 'clean'], $words))),
            $this->intents,
        );

        $normalizedSynonyms = [];
        foreach ($this->synonyms as $from => $to) {
            $normalizedSynonyms[$this->clean($from)] = $this->clean($to);
        }
        // Frasa terpanjang diganti dulu ("paling banyak dibeli" sebelum "dibeli")
        uksort($normalizedSynonyms, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $this->synonyms = $normalizedSynonyms;
    }

    /** Buat dari config Laravel. */
    public static function fromConfig(array $config): self
    {
        return new self(
            $config['intents'] ?? [],
            $config['synonyms'] ?? [],
            (int) ($config['fuzzy_min_length'] ?? 5),
        );
    }

    /**
     * @param array<int, array{id:int, name:string, keywords:string|array|null}> $categories
     */
    public function match(string $message, array $categories = []): IntentResult
    {
        $text = $this->normalize($message);

        return new IntentResult(
            intent: $this->detectIntent($text),
            normalized: $text,
            category: $this->detectCategory($text, $categories),
        );
    }

    /** Huruf kecil, tanpa tanda baca, huruf berulang dirapikan, sinonim diganti. */
    public function normalize(string $message): string
    {
        $text = $this->clean($message);
        $text = preg_replace('/(\p{L})\1{2,}/u', '$1', $text);   // "murahhh" -> "murah"

        $padded = " {$text} ";
        foreach ($this->synonyms as $from => $to) {
            $padded = str_replace(" {$from} ", " {$to} ", $padded);
        }

        return trim(preg_replace('/\s+/u', ' ', $padded));
    }

    private function detectIntent(string $text): Intent
    {
        if ($text === '') {
            return Intent::UNKNOWN;
        }

        $tokens = explode(' ', $text);

        foreach ($this->intents as $name => $keywords) {
            foreach ($keywords as $keyword) {
                if ($this->containsPhrase($text, $keyword) || $this->fuzzyContains($tokens, $keyword)) {
                    return Intent::tryFrom($name) ?? Intent::UNKNOWN;
                }
            }
        }

        return Intent::UNKNOWN;
    }

    /**
     * Cari kategori dari nama atau kata kunci kategori. Kata kunci terpanjang menang,
     * jadi "pensil warna" masuk Gambar & Seni, bukan Alat Tulis ("pensil").
     *
     * @return array{id:int, name:string}|null
     */
    private function detectCategory(string $text, array $categories): ?array
    {
        $best = null;
        $bestLength = 0;

        foreach ($categories as $category) {
            $keywords = $category['keywords'] ?? [];
            if (is_string($keywords)) {
                $keywords = explode(',', $keywords);
            }
            $keywords[] = $category['name'];

            foreach ($keywords as $keyword) {
                $keyword = $this->clean((string) $keyword);
                if ($keyword !== '' && mb_strlen($keyword) > $bestLength && $this->containsPhrase($text, $keyword)) {
                    $best = ['id' => (int) $category['id'], 'name' => (string) $category['name']];
                    $bestLength = mb_strlen($keyword);
                }
            }
        }

        return $best;
    }

    private function containsPhrase(string $text, string $phrase): bool
    {
        return $phrase !== '' && str_contains(" {$text} ", " {$phrase} ");
    }

    /** Toleransi salah ketik 1 huruf untuk kata panjang ("termurh" → "termurah"). */
    private function fuzzyContains(array $tokens, string $keyword): bool
    {
        if (str_contains($keyword, ' ') || mb_strlen($keyword) < $this->fuzzyMinLength) {
            return false;
        }

        foreach ($tokens as $token) {
            if (mb_strlen($token) >= $this->fuzzyMinLength && levenshtein($token, $keyword) <= 1) {
                return true;
            }
        }

        return false;
    }

    private function clean(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}

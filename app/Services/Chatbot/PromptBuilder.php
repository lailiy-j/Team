<?php

namespace App\Services\Chatbot;

/**
 * Menyusun prompt untuk LLM & membaca jawabannya — SDD M-04 langkah (4)–(5).
 *
 * Privasi (UU PDP, SDD 8): yang dikirim ke LLM HANYA pertanyaan saat ini + data katalog.
 * Tidak ada nama, email, nomor HP, atau riwayat pesanan pelanggan.
 */
class PromptBuilder
{
    private string $systemTemplate;

    public function __construct(?string $systemTemplate = null)
    {
        $this->systemTemplate = $systemTemplate ?? (string) config('chatbot.system_prompt');
    }

    /**
     * @param array<int, array{id:int, name:string, category:?string, price:float|int|string, stock:int}> $products
     * @return array<int, array{role:string, content:string}>  format "messages" OpenAI
     */
    public function build(string $question, array $products): array
    {
        $lines = array_map(
            fn (array $p) => implode('|', [
                $p['id'],
                $this->oneLine($p['name']),
                $this->oneLine($p['category'] ?? '-'),
                (int) round((float) $p['price']),
                (int) $p['stock'],
            ]),
            $products,
        );

        $system = str_replace(
            '{katalog_ringkas}',
            $lines ? implode("\n", $lines) : '(belum ada produk)',
            $this->systemTemplate,
        );

        return [
            ['role' => 'system', 'content' => $system],
            // Pertanyaan dipisah dari instruksi supaya tidak bisa "menimpa" aturan (prompt injection)
            ['role' => 'user', 'content' => $question],
        ];
    }

    /**
     * Baca jawaban LLM. Format yang diharapkan: {"reply": "...", "product_ids": [1, 2]}
     * - JSON valid  → reply + product_ids
     * - bukan JSON  → teks saja tanpa kartu produk (SDD Error Handling)
     * - kosong      → null
     *
     * @return array{reply:string, product_ids:int[]}|null
     */
    public function parse(?string $content): ?array
    {
        $content = trim((string) $content);
        if ($content === '') {
            return null;
        }

        // Buang pagar kode ```json ... ``` kalau model menambahkannya
        $content = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $content));

        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $data = json_decode(substr($content, $start, $end - $start + 1), true);

            if (is_array($data) && isset($data['reply']) && is_string($data['reply']) && trim($data['reply']) !== '') {
                $ids = array_values(array_unique(array_filter(
                    array_map('intval', (array) ($data['product_ids'] ?? [])),
                    fn (int $id) => $id > 0,
                )));

                return ['reply' => trim($data['reply']), 'product_ids' => $ids];
            }
        }

        // Mirip JSON tapi rusak/terpotong → jangan tampilkan kurung kurawal mentah ke pelanggan
        if (str_starts_with($content, '{') || str_contains($content, '"reply"')) {
            return null;
        }

        return ['reply' => $content, 'product_ids' => []];
    }

    private function oneLine(string $text): string
    {
        return trim(str_replace(['|', "\n", "\r"], ' ', $text));
    }
}

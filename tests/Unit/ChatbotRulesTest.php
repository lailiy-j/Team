<?php

namespace Tests\Unit;

use App\Enums\Intent;
use App\Services\Chatbot\IntentMatcher;
use App\Services\Chatbot\PromptBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Uji aturan chatbot tanpa database (SDD: pengujian IntentMatcher).
 * Jalankan: php artisan test --filter=ChatbotRulesTest
 */
class ChatbotRulesTest extends TestCase
{
    private IntentMatcher $matcher;

    private array $categories = [
        ['id' => 1, 'name' => 'Alat Tulis', 'keywords' => 'pulpen,bolpen,pena,pen,pensil,spidol,stabilo,penghapus,penggaris'],
        ['id' => 2, 'name' => 'Buku & Kertas', 'keywords' => 'buku,buku tulis,kertas,hvs,folio'],
        ['id' => 4, 'name' => 'Gambar & Seni', 'keywords' => 'pensil warna,krayon,crayon'],
    ];

    protected function setUp(): void
    {
        $config = require __DIR__.'/../../config/chatbot.php';
        $this->matcher = new IntentMatcher($config['intents'], $config['synonyms'], $config['fuzzy_min_length']);
    }

    public static function messages(): array
    {
        return [
            'murah + kategori'      => ['Buku tulis yang murah dong, buat anak SD', Intent::CHEAP, 'Buku & Kertas'],
            'quick reply termurah'  => ['Rekomendasi produk termurah', Intent::CHEAP, null],
            'quick reply premium'   => ['Rekomendasi produk premium', Intent::EXPENSIVE, null],
            'sinonim best seller'   => ['Produk best seller', Intent::BEST_SELLER, null],
            'kategori terpanjang'   => ['pensil warna yang paling laku apa?', Intent::BEST_SELLER, 'Gambar & Seni'],
            'cetak'                 => ['Saya mau cetak dokumen', Intent::PRINT_FORM, null],
            'print'                 => ['sekalian mau print makalah', Intent::PRINT_FORM, null],
            'salah ketik'           => ['pulpen termurh', Intent::CHEAP, 'Alat Tulis'],
            'huruf berulang'        => ['MURAHHH bgt ada ga', Intent::CHEAP, null],
            'cara pesan'            => ['Bagaimana cara pesan dan bayar?', Intent::ORDER_HELP, null],
            'sapaan'                => ['halo kak', Intent::GREETING, null],
            'tidak dikenal + kat.'  => ['ada stabilo kuning?', Intent::UNKNOWN, 'Alat Tulis'],
            'di luar konteks'       => ['siapa presiden indonesia', Intent::UNKNOWN, null],
            'kosong'                => ['', Intent::UNKNOWN, null],
        ];
    }

    #[DataProvider('messages')]
    public function test_intent_dan_kategori_terdeteksi(string $message, Intent $intent, ?string $category): void
    {
        $result = $this->matcher->match($message, $this->categories);

        $this->assertSame($intent, $result->intent);
        $this->assertSame($category, $result->categoryName());
    }

    public function test_parse_jawaban_llm(): void
    {
        $prompts = new PromptBuilder('DAFTAR: {katalog_ringkas}');

        $this->assertSame(
            ['reply' => 'Ada kak.', 'product_ids' => [7, 6]],
            $prompts->parse('{"reply":"Ada kak.","product_ids":[7,"6",7,-1]}'),
        );
        $this->assertSame(['reply' => 'Tersedia!', 'product_ids' => []], $prompts->parse("```json\n{\"reply\":\"Tersedia!\"}\n```"));
        $this->assertSame(['reply' => 'Teks biasa.', 'product_ids' => []], $prompts->parse('Teks biasa.'));
        $this->assertNull($prompts->parse('{"reply": "terpotong'));
        $this->assertNull($prompts->parse(''));
    }

    public function test_prompt_berisi_katalog_dan_pertanyaan_terpisah(): void
    {
        $messages = (new PromptBuilder('DAFTAR:'."\n".'{katalog_ringkas}'))->build('ada pulpen?', [
            ['id' => 6, 'name' => 'Pulpen Gel', 'category' => 'Alat Tulis', 'price' => '3500.00', 'stock' => 96],
        ]);

        $this->assertSame('system', $messages[0]['role']);
        $this->assertStringContainsString('6|Pulpen Gel|Alat Tulis|3500|96', $messages[0]['content']);
        $this->assertSame(['role' => 'user', 'content' => 'ada pulpen?'], $messages[1]);
    }
}

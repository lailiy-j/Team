<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien API LLM berformat OpenAI "chat completions".
 * Cocok untuk Groq, OpenAI, Google Gemini (endpoint kompatibel OpenAI), OpenRouter, dll.
 * Cukup ganti LLM_API_URL, LLM_API_KEY, dan LLM_MODEL di .env.
 *
 * API key hanya dipakai di server dan tidak pernah dikirim ke browser (SRS Aturan Keamanan).
 */
class LlmClient
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? config('chatbot.llm', []);
    }

    public function isEnabled(): bool
    {
        return ! empty($this->config['key']) && ! empty($this->config['url']) && ! empty($this->config['model']);
    }

    /**
     * Kirim messages, kembalikan teks jawaban model.
     *
     * @param array<int, array{role:string, content:string}> $messages
     * @throws RuntimeException kalau timeout (> LLM_TIMEOUT detik), galat HTTP, atau jawaban kosong
     */
    public function chat(array $messages): string
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('LLM belum dikonfigurasi (LLM_API_KEY kosong).');
        }

        $payload = [
            'model'       => $this->config['model'],
            'messages'    => $messages,
            'temperature' => $this->config['temperature'] ?? 0.3,
            'max_tokens'  => $this->config['max_tokens'] ?? 350,
        ];

        if (! empty($this->config['json_mode'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        try {
            $response = Http::withToken($this->config['key'])
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout((int) ($this->config['timeout'] ?? 10))
                ->post($this->config['url'], $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('LLM timeout / tidak dapat dihubungi: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            // Jangan log isi API key; cukup status & potongan body
            throw new RuntimeException(sprintf(
                'LLM HTTP %d: %s',
                $response->status(),
                mb_strimwidth((string) $response->body(), 0, 300, '…'),
            ));
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('LLM mengembalikan jawaban kosong.');
        }

        return $content;
    }
}

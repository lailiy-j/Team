<?php

namespace App\Services\Chatbot;

use App\Enums\Intent;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Orkestrator AI Chatbot — SDD M-04.
 *
 *  pesan → simpan → IntentMatcher
 *     ├─ CHEAP / EXPENSIVE / BEST_SELLER → RecommendationService + templat   (source: rule)
 *     ├─ PRINT_FORM                       → PrintFormFlow                     (source: rule)
 *     ├─ ORDER_HELP / GREETING            → templat                           (source: rule)
 *     └─ UNKNOWN → PromptBuilder → LlmClient → validasi product_ids         (source: llm)
 *                  └─ gagal / timeout → jawaban cadangan + quick reply      (source: fallback)
 *  → simpan balasan → ChatReply JSON
 */
class ChatbotService
{
    public function __construct(
        private IntentMatcher $matcher,
        private RecommendationService $recommendations,
        private PromptBuilder $prompts,
        private LlmClient $llm,
        private PrintFormFlow $printFlow,
    ) {
    }

    /* ======================================================================
     |  Sesi
     * ====================================================================== */

    /** Cari sesi dari cookie tanpa membuat sesi baru. */
    public function findSession(?string $token, ?User $user): ?ChatSession
    {
        $session = $token && Str::isUuid($token)
            ? ChatSession::where('session_token', $token)->first()
            : null;

        // Sesi milik akun lain tidak boleh dipakai
        if ($session && $session->user_id && (int) $session->user_id !== (int) $user?->id) {
            return null;
        }

        return $session;
    }

    /** Cari sesi dari cookie; kalau belum ada, buat baru. */
    public function resolveSession(?string $token, ?User $user): ChatSession
    {
        $session = $this->findSession($token, $user);

        if (! $session) {
            return $this->newSession($user);
        }

        // Guest yang kemudian login: sesi ditautkan ke akunnya
        if ($user && ! $session->user_id) {
            $session->update(['user_id' => $user->id]);
        }

        return $session;
    }

    public function newSession(?User $user): ChatSession
    {
        return ChatSession::create([
            'user_id'       => $user?->id,
            'session_token' => (string) Str::uuid(),
        ]);
    }

    /* ======================================================================
     |  Pesan
     * ====================================================================== */

    public function greeting(): ChatReply
    {
        return new ChatReply(
            text: config('chatbot.templates.GREETING'),
            intent: Intent::GREETING,
            quickReplies: config('chatbot.quick_replies'),
        );
    }

    public function handle(ChatSession $session, string $message, bool $isLoggedIn): ChatReply
    {
        $message = trim(mb_substr($message, 0, (int) config('chatbot.max_message_length', 500)));

        $result = $this->matcher->match($message, $this->categories());

        $this->log($session, 'user', $message, $result->intent->value, null);

        $reply = match (true) {
            $result->intent->isRecommendation()       => $this->recommend($result),
            $result->intent === Intent::PRINT_FORM    => $this->printFlow->start($session, $isLoggedIn),
            $result->intent === Intent::ORDER_HELP    => new ChatReply(config('chatbot.templates.ORDER_HELP'), Intent::ORDER_HELP, 'rule', quickReplies: config('chatbot.quick_replies')),
            $result->intent === Intent::GREETING      => $this->greeting(),
            default                                   => $this->askLlm($session, $message, $result),
        };

        $this->log($session, 'bot', $reply->text, $reply->intent->value, $reply->source, $reply->meta());
        $session->touch();

        return $reply;
    }

    /**
     * Pelanggan melampirkan berkas (📎): tawarkan pilihan sesuai jenis berkas.
     * PDF/DOCX → cetak atau cari barang; gambar → hanya cetak, dengan penjelasan batasannya.
     */
    public function attachmentChoice(ChatSession $session, string $nama, string $ekstensi, DocumentSearch $search): ChatReply
    {
        $bisaCari = $search->supportsTextSearch($ekstensi);

        $reply = new ChatReply(
            text: str_replace(':nama', '"' . $nama . '"', config($bisaCari ? 'chatbot.templates.ATTACH_CHOICE' : 'chatbot.templates.ATTACH_IMAGE_ONLY')),
            intent: Intent::DOCUMENT_SEARCH,
            attachmentActions: $bisaCari ? ['print', 'search'] : ['print'],
        );

        // Yang dicatat hanya nama berkas, bukan isinya
        $this->log($session, 'user', '📎 ' . $nama, Intent::DOCUMENT_SEARCH->value, null);
        $this->log($session, 'bot', $reply->text, $reply->intent->value, 'rule');
        $session->touch();

        return $reply;
    }

    /** Tamu yang menekan "Cari barang dari dokumen": minta login dulu. */
    public function attachmentLogin(ChatSession $session): ChatReply
    {
        $reply = new ChatReply(
            text: config('chatbot.templates.ATTACH_LOGIN'),
            intent: Intent::DOCUMENT_SEARCH,
            action: ['label' => 'Masuk / Daftar', 'url' => url(config('chatbot.urls.login', '/login'))],
        );

        $this->log($session, 'bot', $reply->text, $reply->intent->value, 'rule', $reply->meta());
        $session->touch();

        return $reply;
    }

    /**
     * Cari barang katalog yang disebut di dalam dokumen (teks PDF/DOCX). Berkas tidak disimpan.
     */
    public function searchAttachment(ChatSession $session, string $nama, string $path, string $ekstensi, DocumentSearch $search): ChatReply
    {
        $this->log($session, 'user', '🔍 Cari barang dari ' . $nama, Intent::DOCUMENT_SEARCH->value, null);

        $nama = '"' . $nama . '"';
        $teks = $search->supportsTextSearch($ekstensi) ? $search->extractText($path, $ekstensi) : null;
        $produk = $teks ? $search->findProducts($teks, (int) config('chatbot.max_products', 5)) : collect();
        $label = config('chatbot.labels.DOCUMENT');

        $reply = match (true) {
            $teks === null => new ChatReply(
                text: str_replace(':nama', $nama, config('chatbot.templates.ATTACH_NO_TEXT')),
                intent: Intent::DOCUMENT_SEARCH,
                attachmentActions: ['print'],
            ),
            $produk->isEmpty() => new ChatReply(
                text: str_replace(':nama', $nama, config('chatbot.templates.ATTACH_NOT_FOUND')),
                intent: Intent::DOCUMENT_SEARCH,
                quickReplies: config('chatbot.quick_replies'),
                attachmentActions: ['print'],
            ),
            default => new ChatReply(
                text: str_replace([':nama', ':count'], [$nama, (string) $produk->count()], config('chatbot.templates.ATTACH_FOUND')),
                intent: Intent::DOCUMENT_SEARCH,
                products: $this->recommendations->toCards($produk, $label),
                label: $label,
                attachmentActions: ['print'],
            ),
        };

        $this->log($session, 'bot', $reply->text, $reply->intent->value, 'rule', $reply->meta());
        $session->touch();

        return $reply;
    }

    /** Kejadian dari frontend, mis. formulir cetak berhasil dikirim ke M-06. */
    public function handleEvent(ChatSession $session, string $event, ?int $estimate = null): ?ChatReply
    {
        if ($event === 'print_cancelled') {
            $this->printFlow->cancel($session);

            return null;
        }

        $reply = $this->printFlow->complete($session, $estimate);
        $this->log($session, 'bot', $reply->text, $reply->intent->value, 'rule', $reply->meta());
        $session->touch();

        return $reply;
    }

    /* ======================================================================
     |  Riwayat
     * ====================================================================== */

    /** Pesan sesi ini untuk ditampilkan ulang (kartu produk diambil ulang dengan harga terbaru). */
    public function history(ChatSession $session): array
    {
        $messages = $session->messages()
            ->latest('id')
            ->limit((int) config('chatbot.history_limit', 50))
            ->get()
            ->reverse()
            ->values();

        $allIds = $messages->pluck('meta.product_ids')->flatten()->filter()->unique()->all();
        $products = $allIds
            ? Product::with('category')->whereIn('id', $allIds)->get()->keyBy('id')
            : collect();

        return $messages->map(function (ChatMessage $m) use ($products) {
            $ids = $m->meta['product_ids'] ?? [];
            $items = collect($ids)->map(fn ($id) => $products->get($id))->filter()->values();

            return [
                'sender'   => $m->sender,
                'text'     => $m->message,
                'products' => $items->isEmpty() ? [] : $this->recommendations->toCards($items, $m->meta['label'] ?? null),
                'action'   => $m->meta['action'] ?? null,
            ];
        })->all();
    }

    /** Daftar percakapan milik pelanggan (sidebar "Riwayat"). */
    public function sessionsFor(User $user, ?string $activeToken): array
    {
        return ChatSession::where('user_id', $user->id)
            ->whereHas('messages')
            ->latest('updated_at')
            ->limit(15)
            ->get()
            ->map(fn (ChatSession $s) => [
                'token'  => $s->session_token,
                'title'  => $s->title(),
                'active' => $s->session_token === $activeToken,
            ])
            ->all();
    }

    /* ======================================================================
     |  Jalur rule-based
     * ====================================================================== */

    private function recommend(IntentResult $result): ChatReply
    {
        $intent = $result->intent;

        $products = match ($intent) {
            Intent::CHEAP     => $this->recommendations->cheapest($result->categoryId()),
            Intent::EXPENSIVE => $this->recommendations->mostExpensive($result->categoryId()),
            default           => $this->recommendations->bestSeller($result->categoryId()),
        };

        $kategori = $result->categoryName() ? ' '.$result->categoryName() : '';

        if ($products->isEmpty()) {
            return new ChatReply(
                text: str_replace('{kategori}', $kategori, config('chatbot.templates.EMPTY')),
                intent: $intent,
                quickReplies: config('chatbot.quick_replies'),
            );
        }

        $label = config("chatbot.labels.{$intent->value}");
        $text = str_replace(
            ['{kategori}', ':count'],
            [$kategori, (string) $products->count()],
            config("chatbot.templates.{$intent->value}"),
        );

        return new ChatReply(
            text: $text,
            intent: $intent,
            source: 'rule',
            products: $this->recommendations->toCards($products, $label),
            label: $label,
        );
    }

    /* ======================================================================
     |  Jalur LLM (fallback untuk pertanyaan yang tidak cocok aturan)
     * ====================================================================== */

    private function askLlm(ChatSession $session, string $message, IntentResult $result): ChatReply
    {
        if (! $this->llm->isEnabled()) {
            return $this->fallback($result);
        }

        try {
            $context = $this->recommendations->relevantForPrompt(
                $result->normalized,
                $result->categoryId(),
                (int) config('chatbot.max_llm_context', 30),
            );

            $content = $this->llm->chat(
                $this->prompts->build($message, $this->recommendations->toPromptRows($context))
            );

            $parsed = $this->prompts->parse($content);
            if (! $parsed) {
                throw new \RuntimeException('Jawaban LLM tidak dapat dibaca.');
            }

            // FR-19: hanya produk yang benar-benar ada di database
            $products = $this->recommendations->findValid(
                $parsed['product_ids'],
                (int) config('chatbot.max_llm_products', 4),
            );
            $label = config('chatbot.labels.LLM');

            return new ChatReply(
                text: $parsed['reply'],
                intent: Intent::UNKNOWN,
                source: 'llm',
                products: $this->recommendations->toCards($products, $label),
                quickReplies: $products->isEmpty() ? config('chatbot.quick_replies') : [],
                label: $label,
            );
        } catch (Throwable $e) {
            // NFR-12: catat galat integrasi API — tanpa isi pesan pelanggan
            Log::warning('chatbot.llm_failed', [
                'session_id' => $session->id,
                'error'      => $e->getMessage(),
            ]);

            return $this->fallback($result);
        }
    }

    /** NFR-20: chatbot tetap menjawab memakai mode rule-based / menu pilihan. */
    private function fallback(IntentResult $result): ChatReply
    {
        if ($result->categoryId()) {
            $products = $this->recommendations->bestSeller($result->categoryId());

            if ($products->isNotEmpty()) {
                $label = config('chatbot.labels.BEST_SELLER');

                return new ChatReply(
                    text: "Ini beberapa produk {$result->categoryName()} yang tersedia di toko kami:",
                    intent: Intent::UNKNOWN,
                    source: 'fallback',
                    products: $this->recommendations->toCards($products, $label),
                    quickReplies: config('chatbot.quick_replies'),
                    label: $label,
                );
            }
        }

        return new ChatReply(
            text: config('chatbot.templates.FALLBACK'),
            intent: Intent::UNKNOWN,
            source: 'fallback',
            quickReplies: config('chatbot.quick_replies'),
        );
    }

    /* ======================================================================
     |  Bantuan
     * ====================================================================== */

    /** Kategori + kata kunci, di-cache 10 menit supaya tidak query setiap pesan. */
    private function categories(): array
    {
        return Cache::remember('chatbot.categories', 600, fn () => Category::query()
            ->get(['id', 'nama', 'keywords'])
            ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->nama, 'keywords' => $c->keywords])
            ->all());
    }

    private function log(ChatSession $session, string $sender, string $text, ?string $intent, ?string $source, ?array $meta = null): void
    {
        $session->messages()->create([
            'sender'  => $sender,
            'message' => $text,
            'intent'  => $intent,
            'source'  => $source,
            'meta'    => $meta,
        ]);
    }
}

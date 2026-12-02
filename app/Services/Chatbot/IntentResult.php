<?php

namespace App\Services\Chatbot;

use App\Enums\Intent;

/** Hasil IntentMatcher: intent, teks yang sudah dinormalisasi, dan kategori (kalau disebut). */
final class IntentResult
{
    /**
     * @param array{id:int, name:string}|null $category
     */
    public function __construct(
        public readonly Intent $intent,
        public readonly string $normalized,
        public readonly ?array $category = null,
    ) {
    }

    public function categoryId(): ?int
    {
        return $this->category['id'] ?? null;
    }

    public function categoryName(): ?string
    {
        return $this->category['name'] ?? null;
    }
}

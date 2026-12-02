<?php

namespace App\Services\Chatbot;

use App\Enums\Intent;

/**
 * Bentuk balasan chatbot ke frontend (SDD M-04 Output "ChatReply JSON").
 *
 * {
 *   "reply": "teks",
 *   "products": [ {id, name, price_label, image, url, label, stock, ...} ],
 *   "quick_replies": [ {label, value} ],
 *   "form": null | {type: "print", rates: [...], ...},
 *   "action": null | {label, url},
 *   "intent": "CHEAP", "source": "rule"
 * }
 */
final class ChatReply
{
    public function __construct(
        public readonly string $text,
        public readonly Intent $intent = Intent::UNKNOWN,
        public readonly string $source = 'rule',   // rule | llm | fallback
        public readonly array $products = [],
        public readonly array $quickReplies = [],
        public readonly ?array $form = null,
        public readonly ?array $action = null,
        public readonly ?string $label = null,
        // Tombol untuk berkas yang dilampirkan (📎): 'print' dan/atau 'search'
        public readonly array $attachmentActions = [],
    ) {
    }

    /** Data yang disimpan di chat_messages.meta untuk menampilkan ulang riwayat. */
    public function meta(): ?array
    {
        $meta = array_filter([
            'product_ids' => array_column($this->products, 'id') ?: null,
            'label'       => $this->label,
            'action'      => $this->action,
        ]);

        return $meta ?: null;
    }

    public function toArray(): array
    {
        return [
            'reply'         => $this->text,
            'products'      => $this->products,
            'quick_replies' => $this->quickReplies,
            'form'          => $this->form,
            'action'        => $this->action,
            'attachment_actions' => $this->attachmentActions,
            'intent'        => $this->intent->value,
            'source'        => $this->source,
        ];
    }
}

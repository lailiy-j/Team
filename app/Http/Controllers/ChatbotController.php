<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint AI Chatbot (SDD M-04, Lampiran Route: POST /chatbot/message, publik, throttle:20,1).
 * Bisa dipakai guest maupun pelanggan yang login. Sesi dikenali dari cookie `chat_session`.
 */
class ChatbotController extends Controller
{
    public function __construct(private ChatbotService $chatbot)
    {
    }

    /** POST /chatbot/message — kirim pesan / quick reply / kejadian formulir cetak. */
    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message'  => ['required_without:event', 'nullable', 'string', 'max:'.config('chatbot.max_message_length', 500)],
            'event'    => ['nullable', 'string', 'in:print_submitted,print_cancelled'],
            'estimate' => ['nullable', 'integer', 'min:0'],
        ]);

        $session = $this->session($request);

        if (! empty($data['event'])) {
            $reply = $this->chatbot->handleEvent($session, $data['event'], $data['estimate'] ?? null);

            return $this->respond($session, ['reply' => $reply?->toArray()]);
        }

        $reply = $this->chatbot->handle($session, (string) $data['message'], $request->user() !== null);

        return $this->respond($session, ['reply' => $reply->toArray()]);
    }

    /** GET /chatbot/history — isi percakapan saat halaman dibuka. */
    public function history(Request $request): JsonResponse
    {
        $session = $this->chatbot->findSession(
            $request->cookie(config('chatbot.cookie_name', 'chat_session')),
            $request->user(),
        );

        // Belum pernah chat → cukup kirim sapaan, sesi baru dibuat saat pesan pertama
        if (! $session) {
            return response()->json($this->payload($request, null));
        }

        return $this->respond($session, $this->payload($request, $session));
    }

    /** POST /chatbot/reset — tombol "+ Chat Baru". Sesi lama tetap tersimpan di riwayat. */
    public function reset(Request $request): JsonResponse
    {
        return response()
            ->json($this->payload($request, null))
            ->withoutCookie(config('chatbot.cookie_name', 'chat_session'));
    }

    /** POST /chatbot/sessions/{token}/open — buka percakapan lama dari sidebar (khusus login). */
    public function open(Request $request, string $token): JsonResponse
    {
        $session = ChatSession::where('session_token', $token)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return $this->respond($session, $this->payload($request, $session));
    }

    /* -------------------------------------------------------------------- */

    private function session(Request $request): ChatSession
    {
        return $this->chatbot->resolveSession(
            $request->cookie(config('chatbot.cookie_name', 'chat_session')),
            $request->user(),
        );
    }

    private function payload(Request $request, ?ChatSession $session): array
    {
        $messages = $session ? $this->chatbot->history($session) : [];

        return [
            'messages' => $messages,
            'greeting' => $messages ? null : $this->chatbot->greeting()->toArray(),
            'sessions' => $request->user()
                ? $this->chatbot->sessionsFor($request->user(), $session?->session_token)
                : [],
        ];
    }

    /** Selalu perbarui cookie sesi (HttpOnly, tidak bisa dibaca JavaScript). */
    private function respond(ChatSession $session, array $body): JsonResponse
    {
        return response()
            ->json($body)
            ->withCookie(cookie(
                config('chatbot.cookie_name', 'chat_session'),
                $session->session_token,
                (int) config('chatbot.cookie_minutes', 43200),
            ));
    }
}

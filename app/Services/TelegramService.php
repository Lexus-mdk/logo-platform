<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private string $baseUrl;

    public function __construct()
    {
        $token = config('services.telegram.bot_token');
        $this->baseUrl = "https://api.telegram.org/bot{$token}";
    }

    public function sendMessage(int $chatId, string $text, ?array $replyMarkup = null): array
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if ($replyMarkup) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        return $this->request('sendMessage', $payload);
    }

    public function setWebhook(string $url): array
    {
        $payload = ['url' => $url];

        $secret = config('services.telegram.webhook_secret');
        if ($secret) {
            $payload['secret_token'] = $secret;
        }

        return $this->request('setWebhook', $payload);
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): array
    {
        $payload = ['callback_query_id' => $callbackQueryId];

        if ($text) {
            $payload['text'] = $text;
        }

        return $this->request('answerCallbackQuery', $payload);
    }

    public function deleteWebhook(): array
    {
        return $this->request('deleteWebhook');
    }

    public function getWebhookInfo(): array
    {
        return $this->request('getWebhookInfo');
    }

    private function request(string $method, array $params = []): array
    {
        $response = Http::post("{$this->baseUrl}/{$method}", $params);

        if ($response->failed()) {
            Log::error("Telegram API error [{$method}]", [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
        }

        return $response->json() ?? [];
    }
}

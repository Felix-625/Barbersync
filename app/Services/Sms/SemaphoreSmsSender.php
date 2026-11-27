<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SemaphoreSmsSender implements SmsSender
{
    private const ENDPOINT = 'https://api.semaphore.co/api/v4/messages';

    public function send(string $to, string $message): void
    {
        $apiKey = (string) config('services.semaphore.api_key', '');

        if ($apiKey === '') {
            Log::warning('[SMS] Semaphore driver selected but SEMAPHORE_API_KEY is not configured.', [
                'to' => $to,
            ]);

            return;
        }

        $payload = [
            'apikey' => $apiKey,
            'number' => $to,
            'message' => $message,
        ];

        $senderName = (string) config('services.semaphore.sender_name', '');
        if ($senderName !== '') {
            $payload['sendername'] = $senderName;
        }

        $response = Http::asForm()->timeout(10)->post(self::ENDPOINT, $payload);

        if ($response->failed()) {
            Log::error('[SMS] Semaphore delivery failed', [
                'to' => $to,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }
    }
}

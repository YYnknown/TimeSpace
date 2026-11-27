<?php

namespace App\Services\Vk;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VkMessageService
{
    public function send(int $peerId, string $message, ?array $keyboard = null): void
    {
        if (config('services.vk.dry_run')) {
            Log::info('VK DRY_RUN messages.send', [
                'peer_id' => $peerId,
                'message' => $message,
                'keyboard' => null,
            ]);
            return;
        }

        $token = (string) config('services.vk.group_token');
        $version = (string) config('services.vk.api_version', '5.199');

        $payload = [
            'access_token' => $token,
            'v' => $version,
            'peer_id' => $peerId,
            'random_id' => random_int(1, PHP_INT_MAX),
            'message' => $message,
        ];

        try {
            $resp = Http::asForm()->post('https://api.vk.com/method/messages.send', $payload);

            if (! $resp->ok()) {
                Log::warning('VK messages.send failed', [
                    'peer_id' => $peerId,
                    'status' => $resp->status(),
                    'body' => $resp->body(),
                ]);
                return;
            }

            $json = $resp->json();
            if (isset($json['error'])) {
                Log::warning('VK messages.send error', [
                    'peer_id' => $peerId,
                    'error' => $json['error'],
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('VK messages.send exception', [
                'peer_id' => $peerId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

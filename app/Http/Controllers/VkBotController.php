<?php

namespace App\Http\Controllers;

use App\Services\Vk\VkBookingBotService;
use Illuminate\Http\Request;

class VkBotController extends Controller
{
    public function handle(Request $request, VkBookingBotService $bot)
    {
        $data = $request->all();

        // Важно: confirmation обрабатываем ДО проверки secret
        if (($data['type'] ?? null) === 'confirmation') {
            return response((string) config('services.vk.confirmation_token'), 200)
                ->header('Content-Type', 'text/plain');
        }

        // Проверка secret для остальных событий
        if (($data['secret'] ?? null) !== config('services.vk.secret_key')) {
            return response('Forbidden', 403)->header('Content-Type', 'text/plain');
        }

        if (($data['type'] ?? null) === 'message_new') {
            $message = is_array($data['object']['message'] ?? null) ? $data['object']['message'] : null;
            if ($message) {
                $payload = null;
                if (isset($message['payload']) && is_string($message['payload'])) {
                    $decoded = json_decode($message['payload'], true);
                    if (is_array($decoded)) {
                        $payload = $decoded;
                    }
                }

                $bot->onMessage($message, $payload);
            }

            return response('ok', 200)->header('Content-Type', 'text/plain');
        }

        return response('ok', 200)->header('Content-Type', 'text/plain');
    }
}


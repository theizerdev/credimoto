<?php

namespace App\Services;

use App\Models\UserDeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpoPushService
{
    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $tokens = UserDeviceToken::query()
            ->where('user_id', $userId)
            ->pluck('token')
            ->filter()
            ->values();

        if ($tokens->isEmpty()) {
            return;
        }

        $messages = $tokens->map(fn (string $token) => [
            'to' => $token,
            'title' => $title,
            'body' => $body,
            'sound' => 'default',
            'data' => $data,
        ])->all();

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->post('https://exp.host/--/api/v2/push/send', $messages);

            if ($response->failed()) {
                Log::warning('Expo Push API respondió con error.', [
                    'user_id' => $userId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (Throwable $exception) {
            Log::warning('No se pudo enviar notificación Push vía Expo.', [
                'user_id' => $userId,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}

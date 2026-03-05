<?php

namespace App\Http\Controllers;

use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TelegramWebhookController extends Controller
{
    /**
     * Handle Telegram webhook
     */
    public function handle(Request $request, TelegramService $telegramService): Response
    {
        // Verify token untuk keamanan (optional tapi recommended)
        $token = config('services.telegram.webhook_token');
        if ($token && $request->header('X-Telegram-Bot-API-Secret-Token') !== $token) {
            return response('Unauthorized', 401);
        }

        // Dapatkan update dari Telegram
        $update = $request->json()->all();

        // Handle update
        $telegramService->handleUpdate($update);

        return response('OK', 200);
    }
}

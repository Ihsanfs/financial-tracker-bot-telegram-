<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SetupTelegramWebhook extends Command
{
    protected $signature = 'telegram:setup-webhook';
    protected $description = 'Setup Telegram bot webhook URL';

    public function handle(): void
    {
        $botToken = config('services.telegram.bot_token');
        if (!$botToken || $botToken === 'YOUR_BOT_TOKEN_HERE') {
            $this->error('❌ TELEGRAM_BOT_TOKEN tidak dikonfigurasi di .env file');
            return;
        }

        $webhookUrl = route('telegram.webhook', [], true);
        $webhookToken = config('services.telegram.webhook_token');

        $this->info('🔧 Setup Telegram Webhook...');
        $this->line("URL Webhook: {$webhookUrl}");

        // Set webhook
        $response = Http::post("https://api.telegram.org/bot{$botToken}/setWebhook", [
            'url' => $webhookUrl,
            'secret_token' => $webhookToken,
            'allowed_updates' => ['message', 'callback_query']
        ]);

        if ($response->successful()) {
            $result = $response->json();
            if ($result['ok']) {
                $this->info('✅ Webhook berhasil dikonfigurasi!');
                $this->info("Bot API ID: {$botToken}");
                $this->line('');
                $this->info('💡 Konfigurasi berhasil! Bot Telegram siap menerima pesan.');
            } else {
                $this->error('❌ Error: ' . ($result['description'] ?? 'Unknown error'));
            }
        } else {
            $this->error('❌ Gagal menghubungi Telegram API');
            $this->line($response->body());
        }
    }
}

<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramAlertService
{
    public function sendLoginAlert($user, Request $request): void
    {
        $token = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $chatId = config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID');

        if (!$token || !$chatId) {
            return;
        }

        $name = $user->name ?? $user->username ?? 'User';
        $email = $user->email ?? '-';
        $role = $user->role->name ?? $user->role ?? '-';
        $ip = $request->ip() ?? 'unknown';
        $agent = $request->userAgent() ?? 'unknown';
        $time = now()->setTimezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('Y-m-d H:i:s');

        $message = "🔐 *User Login Alert*\n"
            . "━━━━━━━━━━━━━━━\n"
            . "👤 *User:* {$this->escapeMarkdown($name)}\n"
            . "📧 *Email:* {$this->escapeMarkdown($email)}\n"
            . "🛡️ *Role:* {$this->escapeMarkdown((string) $role)}\n"
            . "🌐 *IP:* `{$ip}`\n"
            . "🕒 *Time:* `{$time}`\n"
            . "💻 *Device:* {$this->escapeMarkdown(mb_strimwidth($agent, 0, 100, '...'))}";

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Telegram login alert failed: ' . $e->getMessage());
        }
    }

    private function escapeMarkdown(string $text): string
    {
        return str_replace(['_', '*', '[', '`'], ['\_', '\*', '\[', '\`'], $text);
    }
}
<?php

namespace App\Services;

use App\Models\TelegramAlertSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

class TelegramAlertService
{
    private const TELEGRAM_MAX_LENGTH = 4000;

    public function send(string $message, ?string $topic = null): bool
    {
        $setting = TelegramAlertSetting::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if (! $setting || blank($setting->bot_token) || blank($setting->chat_id)) {
            return false;
        }

        $text = $this->formatMessage($message, $topic);

        try {
            $response = Http::timeout(10)->post(
                "https://api.telegram.org/bot{$setting->bot_token}/sendMessage",
                [
                    'chat_id'                  => $setting->chat_id,
                    'text'                     => $text,
                    'parse_mode'               => 'HTML',
                    'disable_web_page_preview' => true,
                ]
            );

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    protected function formatMessage(string $message, ?string $topic): string
    {
        $lines = [];

        if ($topic !== null && $topic !== '') {
            $lines[] = "<b>[{$this->escapeHtml($topic)}]</b>";
        }

        $lines[] = $this->escapeHtml($message);
        $lines[] = '';
        $lines[] = '<i>' . now()->format('Y-m-d H:i:s T') . '</i>';

        $text = implode("\n", $lines);

        if (mb_strlen($text) > self::TELEGRAM_MAX_LENGTH) {
            $text = mb_substr($text, 0, self::TELEGRAM_MAX_LENGTH - 3) . '...';
        }

        return $text;
    }

    protected function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

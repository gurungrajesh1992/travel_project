<?php

namespace App\Services\Notifications\Channels;

use Illuminate\Support\Facades\Http;

class TelegramChannel implements NotificationChannel
{
    public function name(): string
    {
        return 'telegram';
    }

    public function isConfigured(): bool
    {
        return config('notifications.telegram.enabled')
            && filled(config('notifications.telegram.bot_token'))
            && $this->chatIds() !== [];
    }

    public function send(string $title, string $body, ?string $url = null): void
    {
        $text = '<b>'.e($title).'</b>'."\n".e($body);
        if ($url) {
            $text .= "\n".e($url);
        }

        foreach ($this->chatIds() as $chatId) {
            Http::timeout(10)
                ->post('https://api.telegram.org/bot'.config('notifications.telegram.bot_token').'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ])
                ->throw();
        }
    }

    /** @return list<string> */
    private function chatIds(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) config('notifications.telegram.chat_ids')))));
    }
}

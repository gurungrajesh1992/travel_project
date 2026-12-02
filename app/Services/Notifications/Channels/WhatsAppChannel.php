<?php

namespace App\Services\Notifications\Channels;

use Illuminate\Support\Facades\Http;

class WhatsAppChannel implements NotificationChannel
{
    public function name(): string
    {
        return 'whatsapp';
    }

    public function isConfigured(): bool
    {
        return config('notifications.whatsapp.enabled')
            && filled(config('notifications.whatsapp.access_token'))
            && filled(config('notifications.whatsapp.phone_number_id'))
            && $this->recipients() !== [];
    }

    public function send(string $title, string $body, ?string $url = null): void
    {
        $text = $title."\n".$body.($url ? "\n".$url : '');
        $template = config('notifications.whatsapp.template');

        foreach ($this->recipients() as $to) {
            $payload = $template
                ? [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'template',
                    'template' => [
                        'name' => $template,
                        'language' => ['code' => config('notifications.whatsapp.template_language')],
                        // Template variables can't contain newlines/tabs.
                        'components' => [[
                            'type' => 'body',
                            'parameters' => [['type' => 'text', 'text' => trim(preg_replace('/\s+/', ' ', $text))]],
                        ]],
                    ],
                ]
                : [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['body' => $text, 'preview_url' => false],
                ];

            Http::timeout(15)
                ->withToken(config('notifications.whatsapp.access_token'))
                ->post(sprintf(
                    'https://graph.facebook.com/%s/%s/messages',
                    config('notifications.whatsapp.api_version'),
                    config('notifications.whatsapp.phone_number_id'),
                ), $payload)
                ->throw();
        }
    }

    /** @return list<string> */
    private function recipients(): array
    {
        return array_values(array_filter(array_map(
            fn ($n) => preg_replace('/\D+/', '', $n),
            explode(',', (string) config('notifications.whatsapp.recipients')),
        )));
    }
}

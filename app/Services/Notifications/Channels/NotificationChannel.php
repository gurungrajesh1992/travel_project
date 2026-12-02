<?php

namespace App\Services\Notifications\Channels;

interface NotificationChannel
{
    /** Value stored in notifications.channel. */
    public function name(): string;

    /** Switched on in config AND has the credentials it needs. */
    public function isConfigured(): bool;

    /** @throws \Throwable on failure so the queued job can retry. */
    public function send(string $title, string $body, ?string $url = null): void;
}

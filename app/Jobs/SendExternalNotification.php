<?php

namespace App\Jobs;

use App\Models\SiteNotification;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendExternalNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function __construct(
        public string $channel,
        public string $type,
        public string $title,
        public string $body,
        public ?string $url,
        public ?string $subjectType,
        public ?int $subjectId,
        public array $data = [],
    ) {
        $this->afterCommit();
    }

    public function handle(NotificationService $service): void
    {
        $channel = $service->channel($this->channel);

        if (! $channel?->isConfigured()) {
            return;
        }

        $channel->send($this->title, $this->body, $this->url);

        // Delivery log row (kept out of the bell because channel != in_app).
        SiteNotification::create([
            'notifiable_type' => $this->subjectType ?? 'system',
            'notifiable_id' => $this->subjectId ?? 0,
            'type' => $this->type,
            'channel' => $this->channel,
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data + ['url' => $this->url],
            'sent_at' => now(),
            'created_at' => now(),
        ]);
    }
}

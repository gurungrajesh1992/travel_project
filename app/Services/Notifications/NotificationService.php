<?php

namespace App\Services\Notifications;

use App\Jobs\SendExternalNotification;
use App\Models\SiteNotification;
use App\Models\User;
use App\Services\Notifications\Channels\FirebaseChannel;
use App\Services\Notifications\Channels\NotificationChannel;
use App\Services\Notifications\Channels\TelegramChannel;
use App\Services\Notifications\Channels\WhatsAppChannel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    public const NEW_BOOKING = 'new_booking';
    public const NEW_INQUIRY = 'new_inquiry';
    public const NEW_QUESTION = 'new_question';
    public const CANCELLATION = 'cancellation';
    public const PAYMENT = 'payment';
    public const REVIEW = 'review';
    public const UPCOMING_TRIP = 'upcoming_trip';

    /** @var array<string, NotificationChannel> */
    private array $channels;

    public function __construct()
    {
        $this->channels = collect([new TelegramChannel, new WhatsAppChannel, new FirebaseChannel])
            ->keyBy(fn (NotificationChannel $c) => $c->name())
            ->all();
    }

    public function channel(string $name): ?NotificationChannel
    {
        return $this->channels[$name] ?? null;
    }

    /**
     * Notify admins/staff: always in-app, plus every configured external channel (queued).
     * Never throws — a notification problem must not break the user's booking/inquiry/etc.
     *
     * @param  array<string, mixed>  $data
     */
    public function notify(string $type, string $title, string $body, ?string $url = null, ?Model $subject = null, array $data = []): void
    {
        try {
            $payload = $data + [
                'url' => $url,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
            ];

            User::query()->whereIn('role', ['admin', 'staff'])->whereNull('suspended_at')->pluck('id')
                ->each(fn (int $userId) => SiteNotification::create([
                    'notifiable_type' => User::class,
                    'notifiable_id' => $userId,
                    'type' => $type,
                    'channel' => 'in_app',
                    'title' => $title,
                    'body' => $body,
                    'data' => $payload,
                    'sent_at' => now(),
                    'created_at' => now(),
                ]));

            foreach ($this->channels as $channel) {
                if ($channel->isConfigured()) {
                    SendExternalNotification::dispatch(
                        $channel->name(), $type, $title, $body, $url,
                        $subject ? $subject::class : null, $subject?->getKey(), $data,
                    );
                }
            }
        } catch (Throwable $e) {
            Log::error('Notification failed: '.$e->getMessage(), ['type' => $type]);
        }
    }
}

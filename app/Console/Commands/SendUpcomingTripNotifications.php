<?php

namespace App\Console\Commands;

use App\Models\SiteNotification;
use App\Models\TourDeparture;
use App\Services\Notifications\NotificationService;
use Illuminate\Console\Command;

class SendUpcomingTripNotifications extends Command
{
    protected $signature = 'notifications:upcoming-trips';

    protected $description = 'Notify admins about tour departures starting soon (see notifications.upcoming_trip_days)';

    public function handle(NotificationService $notifications): int
    {
        $sent = 0;

        foreach (config('notifications.upcoming_trip_days') as $days) {
            $date = today()->addDays($days);

            $departures = TourDeparture::query()
                ->whereDate('departure_date', $date)
                ->where('status', '!=', 'cancelled')
                ->whereHas('bookings', fn ($q) => $q->where('booking_status', 'confirmed'))
                ->with('tour')
                ->withCount(['bookings as confirmed_bookings' => fn ($q) => $q->where('booking_status', 'confirmed')])
                ->get();

            foreach ($departures as $departure) {
                // One reminder per departure per lead time, even if the command runs several times a day.
                $alreadySent = SiteNotification::query()
                    ->where('type', NotificationService::UPCOMING_TRIP)
                    ->where('channel', 'in_app')
                    ->where('data->subject_id', $departure->id)
                    ->where('data->days_before', $days)
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                $notifications->notify(
                    NotificationService::UPCOMING_TRIP,
                    sprintf('Trip starts %s: %s', $days === 1 ? 'tomorrow' : "in {$days} days", $departure->tour?->title),
                    sprintf('Departure %s with %d confirmed booking(s).', $departure->departure_date->format('M j, Y'), $departure->confirmed_bookings),
                    route('admin.calendar.index'),
                    $departure,
                    ['days_before' => $days],
                );
                $sent++;
            }
        }

        $this->info("Sent {$sent} upcoming-trip notification(s).");

        return self::SUCCESS;
    }
}

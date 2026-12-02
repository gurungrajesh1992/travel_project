<?php

namespace Tests\Feature\Notifications;

use App\Jobs\SendExternalNotification;
use App\Models\SiteNotification;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('admin'));

        return $user;
    }

    public function test_contact_form_creates_in_app_notification_for_admins_only(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['role' => 'customer']);

        $this->post('/contact-us', [
            'name' => 'Jane', 'email' => 'jane@example.com', 'message' => 'Hello there',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id, 'type' => 'new_inquiry', 'channel' => 'in_app',
        ]);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $customer->id]);
    }

    public function test_external_channels_are_queued_only_when_configured(): void
    {
        $this->admin();
        Queue::fake();

        app(NotificationService::class)->notify('payment', 'T', 'B');
        Queue::assertNothingPushed();

        config([
            'notifications.telegram.enabled' => true,
            'notifications.telegram.bot_token' => 'abc',
            'notifications.telegram.chat_ids' => '123',
        ]);
        app(NotificationService::class)->notify('payment', 'T', 'B');
        Queue::assertPushed(SendExternalNotification::class, fn ($job) => $job->channel === 'telegram');
    }

    public function test_telegram_job_posts_to_bot_api_and_logs_delivery(): void
    {
        config([
            'notifications.telegram.enabled' => true,
            'notifications.telegram.bot_token' => 'abc',
            'notifications.telegram.chat_ids' => '123,456',
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        (new SendExternalNotification('telegram', 'payment', 'Title', 'Body', 'http://x', null, null))
            ->handle(app(NotificationService::class));

        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'botabc/sendMessage') && $r['chat_id'] === '123');
        $this->assertDatabaseHas('notifications', ['channel' => 'telegram', 'type' => 'payment']);
    }

    public function test_whatsapp_sends_plain_text_without_template(): void
    {
        config([
            'notifications.whatsapp.enabled' => true,
            'notifications.whatsapp.access_token' => 'tok',
            'notifications.whatsapp.phone_number_id' => '999',
            'notifications.whatsapp.recipients' => '+977 981-2345678',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => []])]);

        (new SendExternalNotification('whatsapp', 'payment', 'Title', 'Body', null, null, null))
            ->handle(app(NotificationService::class));

        Http::assertSent(fn ($r) => str_contains($r->url(), '/999/messages') && $r['to'] === '9779812345678' && $r['type'] === 'text');
    }

    public function test_bell_open_marks_read_and_only_own_notifications_are_accessible(): void
    {
        $admin = $this->admin();
        $other = $this->admin();

        $mine = SiteNotification::create([
            'notifiable_type' => User::class, 'notifiable_id' => $admin->id, 'type' => 't', 'channel' => 'in_app',
            'title' => 'Mine', 'data' => ['url' => url('/admin/bookings')], 'created_at' => now(),
        ]);
        $theirs = SiteNotification::create([
            'notifiable_type' => User::class, 'notifiable_id' => $other->id, 'type' => 't', 'channel' => 'in_app',
            'title' => 'Theirs', 'created_at' => now(),
        ]);

        $this->actingAs($admin)->get("/admin/notifications/{$mine->id}/open")->assertRedirect(url('/admin/bookings'));
        $this->assertNotNull($mine->fresh()->read_at);

        $this->actingAs($admin)->get("/admin/notifications/{$theirs->id}/open")->assertNotFound();
        $this->actingAs($admin)->get('/admin/notifications/unread-count')->assertJson(['count' => 0]);
        $this->actingAs($admin)->get('/admin/notifications')->assertOk()->assertSee('Mine');
    }

    public function test_upcoming_trip_command_notifies_once_per_departure_and_lead_time(): void
    {
        $this->admin();
        config(['notifications.upcoming_trip_days' => [1]]);

        $tour = \App\Models\Tour::create(['title' => 'Test Tour', 'slug' => 'test-tour', 'base_price' => 10, 'status' => 'published']);
        $departure = \App\Models\TourDeparture::create([
            'tour_id' => $tour->id, 'departure_date' => today()->addDay(), 'available_seats' => 10, 'booked_seats' => 1, 'status' => 'open',
        ]);
        \App\Models\Booking::create([
            'booking_ref' => 'TT-X', 'tour_id' => $tour->id, 'departure_id' => $departure->id, 'booking_type' => 'instant',
            'guest_name' => 'G', 'guest_email' => 'g@example.com', 'num_adults' => 1, 'num_children' => 0,
            'subtotal' => 10, 'discount_amount' => 0, 'total_amount' => 10,
            'booking_status' => 'confirmed', 'payment_status' => 'paid', 'source' => 'website',
        ]);

        $this->artisan('notifications:upcoming-trips')->assertSuccessful();
        $this->artisan('notifications:upcoming-trips')->assertSuccessful();

        $this->assertSame(1, SiteNotification::where('type', 'upcoming_trip')->count());
    }
}

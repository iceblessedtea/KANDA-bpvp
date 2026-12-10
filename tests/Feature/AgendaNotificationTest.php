<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use App\Notifications\AgendaReminderNotification;
use App\Notifications\DailyAgendaDigestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AgendaNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeAgenda(User $user, Carbon $startedAt, array $overrides = []): Agenda
    {
        $category = Category::query()->first() ?? Category::create([
            'name' => 'Rapat', 'slug' => 'rapat', 'form_type' => 'rapat',
            'color' => 'blue', 'sort_order' => 1, 'is_active' => true,
        ]);

        return Agenda::create(array_merge([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Rapat Uji',
            'location' => 'Ruang A',
            'started_at' => $startedAt,
            'ended_at' => $startedAt->copy()->addHour(),
        ], $overrides));
    }

    public function test_reminder_is_sent_once_for_agenda_starting_within_30_minutes(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-12-10 08:00:00');

        $user = User::factory()->create();
        $soon = $this->makeAgenda($user, Carbon::now()->addMinutes(20));
        $this->makeAgenda($user, Carbon::now()->addMinutes(90), ['title' => 'Nanti']);
        $this->makeAgenda($user, Carbon::now()->subMinutes(10), ['title' => 'Sudah lewat']);

        $this->artisan('agenda:send-reminders')->assertSuccessful();
        $this->artisan('agenda:send-reminders')->assertSuccessful();

        Notification::assertSentToTimes($user, AgendaReminderNotification::class, 1);
        $this->assertNotNull($soon->fresh()->reminded_at);
    }

    public function test_reminder_skips_inactive_users(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-12-10 08:00:00');

        $user = User::factory()->create(['is_active' => false]);
        $this->makeAgenda($user, Carbon::now()->addMinutes(10));

        $this->artisan('agenda:send-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_daily_digest_only_goes_to_users_with_agenda_today(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-10 07:30:00', 'Asia/Makassar'));

        $withAgenda = User::factory()->create();
        $without = User::factory()->create();
        $this->makeAgenda($withAgenda, Carbon::now('Asia/Makassar')->setTime(10, 0));
        $this->makeAgenda($without, Carbon::now('Asia/Makassar')->addDay()->setTime(10, 0));

        $this->artisan('agenda:send-daily-digest')->assertSuccessful();

        Notification::assertSentTo($withAgenda, DailyAgendaDigestNotification::class);
        Notification::assertNotSentTo($without, DailyAgendaDigestNotification::class);
    }

    public function test_notification_page_lists_and_marks_read_with_safe_redirect(): void
    {
        $user = User::factory()->create();
        $agenda = $this->makeAgenda($user, Carbon::now()->addMinutes(10));
        $user->notify(new AgendaReminderNotification($agenda));

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Agenda segera dimulai');

        $notification = $user->notifications()->first();
        $this->actingAs($user)->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('agendas.show', $agenda, false));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_read_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $agenda = $this->makeAgenda($owner, Carbon::now()->addMinutes(10));
        $owner->notify(new AgendaReminderNotification($agenda));

        $this->actingAs($other)
            ->post(route('notifications.read', $owner->notifications()->first()->id))
            ->assertNotFound();
    }

    public function test_push_subscription_can_be_stored_and_removed(): void
    {
        $user = User::factory()->create();
        $payload = [
            'endpoint' => 'https://push.example.com/send/abc123',
            'keys' => ['p256dh' => 'BKey', 'auth' => 'authsecret'],
        ];

        $this->actingAs($user)->postJson(route('push.subscribe'), $payload)->assertCreated();
        $this->assertCount(1, $user->fresh()->pushSubscriptions);

        $this->actingAs($user)
            ->deleteJson(route('push.unsubscribe'), ['endpoint' => $payload['endpoint']])
            ->assertOk();
        $this->assertCount(0, $user->fresh()->pushSubscriptions);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}

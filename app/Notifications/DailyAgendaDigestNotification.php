<?php

namespace App\Notifications;

use App\Models\Agenda;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class DailyAgendaDigestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @var array<int, array{time: string, title: string}> */
    public array $items;

    /** @param Collection<int, Agenda> $agendas */
    public function __construct(Collection $agendas)
    {
        $tz = config('agenda_notifications.timezone');

        $this->items = $agendas
            ->sortBy('started_at')
            ->map(fn ($agenda) => [
                'time' => $agenda->started_at->timezone($tz)->format('H:i'),
                'title' => $agenda->title,
            ])
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    private function title(): string
    {
        return sprintf('Agenda hari ini (%d)', count($this->items));
    }

    private function body(): string
    {
        return collect($this->items)
            ->map(fn ($i) => $i['time'].' '.$i['title'])
            ->implode("\n");
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'digest',
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => route('dashboard', [], false),
        ];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title())
            ->icon(asset('images/logo-kanda.png'))
            ->body($this->body())
            ->tag('daily-digest')
            ->data(['url' => route('dashboard', [], false)]);
    }
}

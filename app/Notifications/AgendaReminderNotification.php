<?php

namespace App\Notifications;

use App\Models\Agenda;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class AgendaReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Agenda $agenda) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    private function title(): string
    {
        return 'Agenda segera dimulai';
    }

    private function body(): string
    {
        $tz = config('agenda_notifications.timezone');

        return sprintf(
            '%s — pukul %s WITA, %s',
            $this->agenda->title,
            $this->agenda->started_at->timezone($tz)->format('H:i'),
            $this->agenda->location,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'reminder',
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => route('agendas.show', $this->agenda, false),
        ];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title())
            ->icon(asset('images/logo-kanda.png'))
            ->body($this->body())
            ->tag('agenda-'.$this->agenda->id)
            ->data(['url' => route('agendas.show', $this->agenda, false)]);
    }
}

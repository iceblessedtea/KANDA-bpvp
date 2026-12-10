<?php

namespace App\Console\Commands;

use App\Models\Agenda;
use App\Notifications\AgendaReminderNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('agenda:send-reminders')]
#[Description('Kirim pengingat untuk agenda yang akan dimulai dalam waktu dekat')]
class SendAgendaReminders extends Command
{
    public function handle(): int
    {
        $now = Carbon::now();
        $until = $now->copy()->addMinutes((int) config('agenda_notifications.reminder_minutes_before'));

        $agendas = Agenda::query()
            ->with('user')
            ->whereNull('reminded_at')
            ->where('started_at', '>', $now)
            ->where('started_at', '<=', $until)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        foreach ($agendas as $agenda) {
            $agenda->user->notify(new AgendaReminderNotification($agenda));
            $agenda->forceFill(['reminded_at' => $now])->saveQuietly();
        }

        $this->info("Pengingat terkirim: {$agendas->count()}");

        return self::SUCCESS;
    }
}

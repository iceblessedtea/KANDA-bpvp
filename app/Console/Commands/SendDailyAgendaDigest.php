<?php

namespace App\Console\Commands;

use App\Models\Agenda;
use App\Models\User;
use App\Notifications\DailyAgendaDigestNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('agenda:send-daily-digest')]
#[Description('Kirim ringkasan agenda hari ini ke setiap pegawai aktif yang punya agenda')]
class SendDailyAgendaDigest extends Command
{
    public function handle(): int
    {
        $tz = config('agenda_notifications.timezone');
        $start = Carbon::now($tz)->startOfDay();
        $end = $start->copy()->endOfDay();

        $sent = 0;

        User::query()
            ->where('is_active', true)
            ->whereHas('agendas', fn ($q) => $q->whereBetween('started_at', [$start, $end]))
            ->each(function (User $user) use ($start, $end, &$sent): void {
                $agendas = Agenda::query()
                    ->where('user_id', $user->id)
                    ->whereBetween('started_at', [$start, $end])
                    ->get();

                $user->notify(new DailyAgendaDigestNotification($agendas));
                $sent++;
            });

        $this->info("Ringkasan terkirim: {$sent}");

        return self::SUCCESS;
    }
}

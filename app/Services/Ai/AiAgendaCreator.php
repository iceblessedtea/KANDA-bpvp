<?php

namespace App\Services\Ai;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class AiAgendaCreator
{
    private const TZ = 'Asia/Makassar';

    /**
     * Validasi & normalisasi hasil JSON AI, terapkan default aman, lalu simpan agenda sebagai Draf AI.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Agenda
    {
        $formType = in_array($data['form_type'] ?? null, ['rapat', 'tamu', 'lainnya'], true)
            ? (string) $data['form_type']
            : 'lainnya';

        $category = Category::query()->active()->where('form_type', $formType)->first()
            ?? Category::query()->active()->where('form_type', 'lainnya')->first()
            ?? Category::query()->active()->ordered()->first();

        if (! $category) {
            throw new GroqException('Belum ada kategori agenda aktif di sistem.');
        }

        $effectiveType = (string) $category->form_type;
        $startedAt = $this->parseDateTime($data['started_at'] ?? null) ?? Carbon::now(self::TZ);
        $endedAt = $this->parseDateTime($data['ended_at'] ?? null);
        if (! $endedAt || $endedAt->lt($startedAt)) {
            $endedAt = $startedAt->copy()->addHour();
        }

        $title = $this->cleanText($data['title'] ?? null, 200) ?? 'Agenda Draf AI';
        $location = $this->cleanText($data['location'] ?? null, 200) ?? 'Belum diisi';

        return DB::transaction(function () use ($user, $category, $effectiveType, $title, $location, $startedAt, $endedAt, $data): Agenda {
            $agenda = Agenda::create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'title' => $title,
                'location' => $location,
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'is_ai_draft' => true,
            ]);

            if ($effectiveType === 'rapat') {
                $meeting = is_array($data['meeting'] ?? null) ? $data['meeting'] : [];
                $agenda->meeting()->create([
                    'chairperson' => $this->cleanText($meeting['chairperson'] ?? null, 150) ?? 'Belum diisi',
                    'participants' => $this->cleanText($meeting['participants'] ?? null, 5000) ?? 'Belum diisi',
                    'discussion' => $this->cleanText($meeting['discussion'] ?? null, 20000) ?? 'Belum diisi',
                    'decisions' => $this->cleanText($meeting['decisions'] ?? null, 10000),
                    'follow_ups' => $this->cleanText($meeting['follow_ups'] ?? null, 10000),
                ]);
            } elseif ($effectiveType === 'tamu') {
                $guest = is_array($data['guest'] ?? null) ? $data['guest'] : [];
                $rawVacancies = is_array($data['vacancies'] ?? null) ? $data['vacancies'] : [];
                $vacancies = $this->normalizeVacancies($rawVacancies);

                $agenda->guestVisit()->create([
                    'company_name' => $this->cleanText($guest['company_name'] ?? null, 200) ?? 'Belum diisi',
                    'representative_name' => $this->cleanText($guest['representative_name'] ?? null, 150) ?? 'Belum diisi',
                    'representative_contact' => $this->cleanText($guest['representative_contact'] ?? null, 100) ?? 'Belum diisi',
                    'representative_position' => $this->cleanText($guest['representative_position'] ?? null, 100),
                    'purpose' => $this->cleanText($guest['purpose'] ?? null, 5000) ?? 'Belum diisi',
                    'has_job_vacancy' => count($vacancies) > 0,
                ]);

                if (count($vacancies) > 0) {
                    $agenda->jobVacancies()->createMany($vacancies);
                }
            } else {
                $other = is_array($data['other'] ?? null) ? $data['other'] : [];
                $agenda->otherActivity()->create([
                    'description' => $this->cleanText($other['description'] ?? null, 20000) ?? 'Belum diisi',
                    'result' => $this->cleanText($other['result'] ?? null, 10000),
                ]);
            }

            return $agenda;
        });
    }

    /**
     * @param  array<int, mixed>  $rawVacancies
     * @return array<int, array<string, mixed>>
     */
    private function normalizeVacancies(array $rawVacancies): array
    {
        $result = [];

        foreach (array_slice($rawVacancies, 0, 20) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $position = $this->cleanText($item['position'] ?? null, 150);
            if (! $position) {
                continue;
            }

            $quota = max(1, min(9999, (int) ($item['quota'] ?? 1)));

            $result[] = [
                'position' => $position,
                'quota' => $quota,
                'qualifications' => $this->cleanText($item['qualifications'] ?? null, 5000) ?? 'Belum diisi',
                'work_location' => $this->cleanText($item['work_location'] ?? null, 150),
                'deadline' => $this->parseDate($item['deadline'] ?? null),
            ];
        }

        return $result;
    }

    private function cleanText(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return Str::limit($trimmed, $maxLength, '');
    }

    private function parseDateTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value), self::TZ);
        } catch (Throwable) {
            return null;
        }
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value), self::TZ)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\AiRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiAgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.groq.key' => 'gsk_test_key']);

        Category::create(['name' => 'Rapat', 'slug' => 'rapat', 'form_type' => 'rapat', 'color' => 'blue', 'sort_order' => 1, 'is_active' => true]);
        Category::create(['name' => 'Tamu Perusahaan', 'slug' => 'tamu-perusahaan', 'form_type' => 'tamu', 'color' => 'amber', 'sort_order' => 2, 'is_active' => true]);
        Category::create(['name' => 'Kegiatan Lainnya', 'slug' => 'kegiatan-lainnya', 'form_type' => 'lainnya', 'color' => 'emerald', 'sort_order' => 3, 'is_active' => true]);
    }

    public function test_text_only_creates_meeting_agenda_as_ai_draft(): void
    {
        $payload = [
            'form_type' => 'rapat',
            'title' => 'Rapat Persiapan Pelatihan Las',
            'location' => 'Ruang Rapat Lt. 2',
            'started_at' => '2026-12-10 09:00',
            'ended_at' => '2026-12-10 11:00',
            'meeting' => [
                'chairperson' => 'Kepala BPVP Kendari',
                'participants' => "Instruktur Las\nStaf Pelatihan",
                'discussion' => 'Pembahasan jadwal seleksi peserta.',
                'decisions' => 'Seleksi dimulai Senin depan.',
                'follow_ups' => 'Kirim undangan penguji.',
            ],
            'guest' => [
                'company_name' => null,
                'representative_name' => null,
                'representative_contact' => null,
                'representative_position' => null,
                'purpose' => null,
                'has_job_vacancy' => false,
            ],
            'vacancies' => [],
            'other' => ['description' => null, 'result' => null],
        ];

        Http::fake([
            'api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($payload)]]],
            ]),
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('agendas.ai.store'), [
            'input_text' => 'Rapat persiapan pelatihan las jam 9-11 dipimpin Kepala BPVP.',
        ]);

        $aiRequest = AiRequest::firstOrFail();
        $response->assertRedirect(route('agendas.ai.show', $aiRequest));

        $this->assertSame(AiRequest::DONE, $aiRequest->status);
        $this->assertNotNull($aiRequest->agenda_id);

        $agenda = Agenda::with('meeting')->findOrFail($aiRequest->agenda_id);
        $this->assertTrue($agenda->is_ai_draft);
        $this->assertSame('Rapat Persiapan Pelatihan Las', $agenda->title);
        $this->assertSame('Kepala BPVP Kendari', $agenda->meeting->chairperson);

        // Halaman status otomatis mengarahkan ke detail agenda
        $this->actingAs($user)
            ->get(route('agendas.ai.show', $aiRequest))
            ->assertRedirect(route('agendas.show', $agenda));
    }

    public function test_image_and_audio_pipeline_extracts_guest_vacancies_and_cleans_up_files(): void
    {
        Storage::fake('local');

        $payload = [
            'form_type' => 'tamu',
            'title' => 'Kunjungan Rekrutmen PT Mitra Nikel',
            'location' => 'Ruang Kemitraan',
            'started_at' => '2026-12-10 13:30',
            'ended_at' => '2026-12-10 15:00',
            'meeting' => ['chairperson' => null, 'participants' => null, 'discussion' => null, 'decisions' => null, 'follow_ups' => null],
            'guest' => [
                'company_name' => 'PT Mitra Nikel',
                'representative_name' => 'Budi Santoso',
                'representative_contact' => '08123456789',
                'representative_position' => 'HR Lead',
                'purpose' => 'Rekrutmen alumni las.',
                'has_job_vacancy' => true,
            ],
            'vacancies' => [
                [
                    'position' => 'Welder 3G',
                    'quota' => 10,
                    'qualifications' => 'Sertifikat BNSP Las',
                    'work_location' => 'Morosi',
                    'deadline' => '2026-12-31',
                ],
            ],
            'other' => ['description' => null, 'result' => null],
        ];

        Http::fake([
            'api.groq.com/openai/v1/audio/transcriptions' => Http::response([
                'text' => 'Tadi kunjungan PT Mitra Nikel bertemu Pak Budi.',
            ]),
            'api.groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => 'Lowongan Welder 3G kuota 10 orang di Morosi.']]]])
                ->push(['choices' => [['message' => ['content' => json_encode($payload)]]]]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('agendas.ai.store'), [
            'images' => [UploadedFile::fake()->image('brosur.jpg', 400, 400)],
            'audio' => UploadedFile::fake()->create('rekaman.mp3', 100, 'audio/mpeg'),
        ])->assertRedirect();

        $aiRequest = AiRequest::firstOrFail();
        $this->assertSame(AiRequest::DONE, $aiRequest->status);

        $agenda = Agenda::with(['guestVisit', 'jobVacancies'])->findOrFail($aiRequest->agenda_id);
        $this->assertTrue($agenda->guestVisit->has_job_vacancy);
        $this->assertSame('PT Mitra Nikel', $agenda->guestVisit->company_name);
        $this->assertCount(1, $agenda->jobVacancies);
        $this->assertSame('Welder 3G', $agenda->jobVacancies->first()->position);

        // File sementara dihapus otomatis setelah selesai
        foreach ($aiRequest->files as $file) {
            Storage::disk('local')->assertMissing($file['path']);
        }
    }

    public function test_missing_required_fields_get_safe_defaults(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Makassar'));

        $payload = [
            'form_type' => 'lainnya',
            'title' => null,
            'location' => null,
            'started_at' => null,
            'ended_at' => null,
            'meeting' => ['chairperson' => null, 'participants' => null, 'discussion' => null, 'decisions' => null, 'follow_ups' => null],
            'guest' => ['company_name' => null, 'representative_name' => null, 'representative_contact' => null, 'representative_position' => null, 'purpose' => null, 'has_job_vacancy' => false],
            'vacancies' => [],
            'other' => ['description' => 'Cek peralatan bengkel.', 'result' => null],
        ];

        Http::fake([
            'api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($payload)]]],
            ]),
        ]);

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('agendas.ai.store'), [
            'input_text' => 'Cek peralatan bengkel.',
        ])->assertRedirect();

        $agenda = Agenda::firstOrFail();
        $this->assertSame('Agenda Draf AI', $agenda->title);
        $this->assertSame('Belum diisi', $agenda->location);
        $this->assertSame('2026-12-10 10:00', $agenda->started_at->timezone('Asia/Makassar')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-10 11:00', $agenda->ended_at->timezone('Asia/Makassar')->format('Y-m-d H:i'));
        $this->assertTrue($agenda->is_ai_draft);

        Carbon::setTestNow();
    }

    public function test_owner_can_confirm_ai_draft_and_others_cannot(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::where('form_type', 'lainnya')->firstOrFail();

        $agenda = Agenda::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Draf',
            'location' => 'Belum diisi',
            'started_at' => now(),
            'ended_at' => now()->addHour(),
            'is_ai_draft' => true,
        ]);

        $this->actingAs($other)
            ->patch(route('agendas.ai.confirm', $agenda))
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('agendas.ai.confirm', $agenda))
            ->assertRedirect(route('agendas.show', $agenda));

        $this->assertFalse($agenda->fresh()->is_ai_draft);
    }

    public function test_requires_at_least_one_input(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('agendas.ai.store'), [])
            ->assertSessionHasErrors('input_text');
    }

    public function test_user_cannot_view_or_poll_another_users_ai_request(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $aiRequest = AiRequest::create([
            'user_id' => $owner->id,
            'status' => AiRequest::PENDING,
            'input_text' => 'Rahasia',
        ]);

        $this->actingAs($other)->get(route('agendas.ai.show', $aiRequest))->assertForbidden();
        $this->actingAs($other)->getJson(route('agendas.ai.status', $aiRequest))->assertForbidden();
    }

    public function test_groq_error_marks_request_as_failed(): void
    {
        Http::fake([
            'api.groq.com/openai/v1/chat/completions' => Http::response([
                'error' => ['message' => 'Invalid API Key'],
            ], 401),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('agendas.ai.store'), [
            'input_text' => 'Catatan rapat uji.',
        ])->assertRedirect();

        $aiRequest = AiRequest::firstOrFail();
        $this->assertSame(AiRequest::FAILED, $aiRequest->status);
        $this->assertStringContainsString('401', (string) $aiRequest->error);
        $this->assertSame(0, Agenda::count());
    }
}

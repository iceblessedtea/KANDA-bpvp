<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\AgendaVacancyFlyer;
use App\Models\Category;
use App\Models\User;
use App\Services\VacancyFlyerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class VacancyFlyerTest extends TestCase
{
    use RefreshDatabase;

    private Category $tamuCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tamuCategory = Category::create([
            'name' => 'Tamu Perusahaan',
            'slug' => 'tamu-perusahaan',
            'form_type' => 'tamu',
            'color' => 'amber',
            'sort_order' => 2,
            'is_active' => true,
        ]);
    }

    public function test_guest_visit_with_flyer_photo_only_succeeds_without_manual_vacancies(): void
    {
        Storage::fake('public');

        $staff = User::factory()->create();
        $flyerFile = UploadedFile::fake()->image('flyer-lowongan-pt-mitra.jpg', 2400, 3200);
        $now = Carbon::now('Asia/Makassar');

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => $now->format('Y-m-d\TH:i'),
            'title' => 'Kunjungan Rekrutmen PT Mitra',
            'location' => 'Ruang Kemitraan BPVP',
            'category_id' => $this->tamuCategory->id,
            'guest' => [
                'company_name' => 'PT Mitra Industri Sultra',
                'representative_name' => 'Tim Rekrutmen',
                'representative_contact' => '081200001111',
                'purpose' => 'Menyerahkan flyer lowongan kerja untuk alumni BPVP.',
                'has_job_vacancy' => '1',
            ],
            'vacancy_flyers' => [$flyerFile],
        ]);

        $agenda = Agenda::first();
        $this->assertNotNull($agenda);
        $response->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseHas('agenda_guest_visits', [
            'agenda_id' => $agenda->id,
            'has_job_vacancy' => 1,
        ]);
        $this->assertDatabaseCount('job_vacancies', 0);
        $this->assertDatabaseCount('agenda_vacancy_flyers', 1);

        $flyer = AgendaVacancyFlyer::first();
        $this->assertNotNull($flyer);
        $this->assertSame(1920, $flyer->width);
        $this->assertSame(2560, $flyer->height);
        Storage::disk('public')->assertExists($flyer->path);
        Storage::disk('public')->assertExists($flyer->thumbnail_path);

        // Detail & dashboard display flyer indicators
        $this->actingAs($staff)->get(route('agendas.show', $agenda))
            ->assertOk()
            ->assertSee('flyer-lowongan-pt-mitra.jpg')
            ->assertSee('1 Flyer');

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 Flyer');
    }

    public function test_detail_flyer_upload_delete_and_policy_authorization(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => 'staff']);
        $otherStaff = User::factory()->create(['role' => 'staff']);

        $agenda = Agenda::create([
            'user_id' => $owner->id,
            'category_id' => $this->tamuCategory->id,
            'title' => 'Kunjungan Perusahaan',
            'location' => 'Ruang Tamu',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);
        $agenda->guestVisit()->create([
            'company_name' => 'PT Contoh',
            'representative_name' => 'HRD',
            'representative_contact' => '0811223344',
            'purpose' => 'Kunjungan',
            'has_job_vacancy' => false,
        ]);

        // Other staff forbidden
        $this->actingAs($otherStaff)->post(route('agendas.vacancy-flyers.store', $agenda), [
            'vacancy_flyers' => [UploadedFile::fake()->image('susup.jpg', 800, 1000)],
        ])->assertForbidden();

        // Owner uploads flyer -> automatically sets has_job_vacancy = true
        $this->actingAs($owner)->post(route('agendas.vacancy-flyers.store', $agenda), [
            'vacancy_flyers' => [UploadedFile::fake()->image('brosur-loker.png', 1000, 1400)],
        ])->assertRedirect();

        $this->assertTrue($agenda->guestVisit->fresh()->has_job_vacancy);
        $flyer = AgendaVacancyFlyer::first();
        $this->assertNotNull($flyer);
        Storage::disk('public')->assertExists($flyer->path);

        // Other staff cannot delete
        $this->actingAs($otherStaff)->delete(route('vacancy-flyers.destroy', $flyer))->assertForbidden();

        // Owner deletes flyer -> physical files removed
        $this->actingAs($owner)->delete(route('vacancy-flyers.destroy', $flyer))->assertRedirect();
        $this->assertDatabaseMissing('agenda_vacancy_flyers', ['id' => $flyer->id]);
        Storage::disk('public')->assertMissing($flyer->path);
        Storage::disk('public')->assertMissing($flyer->thumbnail_path);
    }

    public function test_editing_with_existing_flyer_passes_and_toggling_vacancy_off_cleans_up_flyers(): void
    {
        Storage::fake('public');

        $staff = User::factory()->create();
        $now = Carbon::now('Asia/Makassar');

        $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => $now->format('Y-m-d\TH:i'),
            'title' => 'Kunjungan Awal',
            'location' => 'Ruang Kemitraan',
            'category_id' => $this->tamuCategory->id,
            'guest' => [
                'company_name' => 'PT Nikel Kendari',
                'representative_name' => 'Manajer HR',
                'representative_contact' => '081300001111',
                'purpose' => 'Kerjasama',
                'has_job_vacancy' => '1',
            ],
            'vacancy_flyers' => [UploadedFile::fake()->image('flyer.jpg', 1000, 1200)],
        ])->assertRedirect();

        $agenda = Agenda::first();
        $flyer = AgendaVacancyFlyer::first();
        Storage::disk('public')->assertExists($flyer->path);

        // Edit without uploading new flyers or manual vacancies succeeds because existing flyer exists
        $this->actingAs($staff)->put(route('agendas.update', $agenda), [
            'started_at' => $now->format('Y-m-d\TH:i'),
            'title' => 'Kunjungan Diperbarui',
            'location' => 'Ruang Kemitraan',
            'category_id' => $this->tamuCategory->id,
            'guest' => [
                'company_name' => 'PT Nikel Kendari',
                'representative_name' => 'Manajer HR',
                'representative_contact' => '081300001111',
                'purpose' => 'Kerjasama diperbarui',
                'has_job_vacancy' => '1',
            ],
        ])->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseCount('agenda_vacancy_flyers', 1);

        // Toggle has_job_vacancy OFF -> deletes flyers & physical files
        $this->actingAs($staff)->put(route('agendas.update', $agenda), [
            'started_at' => $now->format('Y-m-d\TH:i'),
            'title' => 'Kunjungan Tanpa Lowongan',
            'location' => 'Ruang Kemitraan',
            'category_id' => $this->tamuCategory->id,
            'guest' => [
                'company_name' => 'PT Nikel Kendari',
                'representative_name' => 'Manajer HR',
                'representative_contact' => '081300001111',
                'purpose' => 'Kunjungan biasa',
                'has_job_vacancy' => '0',
            ],
        ])->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseCount('agenda_vacancy_flyers', 0);
        Storage::disk('public')->assertMissing($flyer->path);
        Storage::disk('public')->assertMissing($flyer->thumbnail_path);
    }

    public function test_failed_flyer_processing_rolls_back_agenda(): void
    {
        Storage::fake('public');

        $staff = User::factory()->create();

        $mockService = $this->createMock(VacancyFlyerService::class);
        $mockService->expects($this->once())
            ->method('storeMany')
            ->willThrowException(new RuntimeException('Simulasi gagal olah flyer'));
        $mockService->expects($this->once())
            ->method('cleanupFiles');

        $this->app->instance(VacancyFlyerService::class, $mockService);

        $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Kunjungan Gagal Flyer',
            'location' => 'Ruang Tamu',
            'category_id' => $this->tamuCategory->id,
            'guest' => [
                'company_name' => 'PT Gagal',
                'representative_name' => 'HR',
                'representative_contact' => '08110000',
                'purpose' => 'Uji rollback',
                'has_job_vacancy' => '1',
            ],
            'vacancy_flyers' => [UploadedFile::fake()->image('rusak.jpg', 600, 800)],
        ])->assertSessionHasErrors('general');

        $this->assertDatabaseCount('agendas', 0);
        $this->assertDatabaseCount('agenda_vacancy_flyers', 0);
    }
}

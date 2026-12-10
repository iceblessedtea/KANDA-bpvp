<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgendaDynamicFormTest extends TestCase
{
    use RefreshDatabase;

    private Category $rapat;

    private Category $tamu;

    private Category $lainnya;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rapat = Category::create([
            'name' => 'Rapat',
            'slug' => 'rapat',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->tamu = Category::create([
            'name' => 'Tamu Perusahaan',
            'slug' => 'tamu-perusahaan',
            'form_type' => 'tamu',
            'color' => 'amber',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $this->lainnya = Category::create([
            'name' => 'Kegiatan Lainnya',
            'slug' => 'kegiatan-lainnya',
            'form_type' => 'lainnya',
            'color' => 'emerald',
            'sort_order' => 3,
            'is_active' => true,
        ]);
    }

    public function test_create_rapat_agenda_saves_only_meeting_detail(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Rapat Persiapan Uji Kompetensi',
            'location' => 'Ruang Rapat Utama',
            'category_id' => $this->rapat->id,
            'meeting' => [
                'chairperson' => 'Kepala Balai',
                'participants' => "Instruktur A\nInstruktur B",
                'discussion' => 'Pembahasan jadwal uji kompetensi.',
                'decisions' => 'Dilaksanakan pekan depan.',
                'follow_ups' => 'Kirim surat ke LSP.',
            ],
            // Attempt injecting hidden category payload
            'other' => [
                'description' => 'Seharusnya tidak tersimpan',
            ],
        ]);

        $agenda = Agenda::first();
        $this->assertNotNull($agenda);
        $response->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseHas('agenda_meetings', [
            'agenda_id' => $agenda->id,
            'chairperson' => 'Kepala Balai',
        ]);
        $this->assertDatabaseCount('agenda_guest_visits', 0);
        $this->assertDatabaseCount('agenda_other_activities', 0);
    }

    public function test_guest_visit_with_job_vacancy_toggle_requires_at_least_one_vacancy(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Kunjungan PT Mitra',
            'location' => 'Ruang Kemitraan',
            'category_id' => $this->tamu->id,
            'guest' => [
                'company_name' => 'PT Mitra Industri',
                'representative_name' => 'Staf HRD',
                'representative_contact' => '0811111111',
                'purpose' => 'Penjajakan rekrutmen',
                'has_job_vacancy' => '1',
            ],
            'vacancies' => [],
        ]);

        $response->assertSessionHasErrors('vacancies');
        $this->assertDatabaseCount('agendas', 0);
    }

    public function test_guest_visit_with_vacancies_saves_structured_rows(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Kunjungan Rekrutmen PT Industri',
            'location' => 'Ruang Kemitraan',
            'category_id' => $this->tamu->id,
            'guest' => [
                'company_name' => 'PT Industri Kendari',
                'representative_name' => 'Manajer SDM',
                'representative_contact' => '0812000000',
                'representative_position' => 'HR Manager',
                'purpose' => 'Perekrutan lulusan',
                'has_job_vacancy' => '1',
            ],
            'vacancies' => [
                [
                    'position' => 'Welder 3G',
                    'quota' => 10,
                    'qualifications' => 'Sertifikat BNSP Las',
                    'work_location' => 'Morosi',
                    'deadline' => '2026-12-30',
                ],
                [
                    'position' => 'Teknisi Listrik',
                    'quota' => 5,
                    'qualifications' => 'Lulusan Teknik Listrik',
                    'work_location' => 'Kendari',
                    'deadline' => null,
                ],
            ],
        ]);

        $agenda = Agenda::first();
        $this->assertNotNull($agenda);
        $response->assertRedirect(route('agendas.show', $agenda));
        $this->assertDatabaseHas('agenda_guest_visits', [
            'agenda_id' => $agenda->id,
            'company_name' => 'PT Industri Kendari',
            'has_job_vacancy' => 1,
        ]);
        $this->assertDatabaseCount('job_vacancies', 2);
    }

    public function test_create_other_activity_agenda_and_validation_failure(): void
    {
        $staff = User::factory()->create();

        // Missing description fails
        $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Perawatan Bengkel',
            'location' => 'Workshop Las',
            'category_id' => $this->lainnya->id,
            'other' => ['description' => ''],
        ])->assertSessionHasErrors('other.description');

        // Valid submit succeeds
        $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Perawatan Bengkel',
            'location' => 'Workshop Las',
            'category_id' => $this->lainnya->id,
            'other' => [
                'description' => 'Pengecekan mesin las inverter.',
                'result' => 'Semua mesin siap dipakai.',
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('agenda_other_activities', [
            'description' => 'Pengecekan mesin las inverter.',
        ]);
    }

    public function test_changing_category_on_edit_replaces_old_details_and_toggling_vacancy_off_deletes_rows(): void
    {
        $staff = User::factory()->create();

        $agenda = Agenda::create([
            'user_id' => $staff->id,
            'category_id' => $this->rapat->id,
            'title' => 'Agenda Berubah',
            'location' => 'Ruang 1',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);
        $agenda->meeting()->create([
            'chairperson' => 'Pimpinan',
            'participants' => 'Peserta',
            'discussion' => 'Pembahasan lama',
        ]);

        // Switch from rapat -> tamu with vacancy
        $this->actingAs($staff)->put(route('agendas.update', $agenda), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Agenda Berubah Jadi Tamu',
            'location' => 'Ruang Tamu',
            'category_id' => $this->tamu->id,
            'guest' => [
                'company_name' => 'PT Contoh Baru',
                'representative_name' => 'Perwakilan',
                'representative_contact' => '0812345',
                'purpose' => 'Kunjungan kerja sama',
                'has_job_vacancy' => '1',
            ],
            'vacancies' => [
                [
                    'position' => 'Operator',
                    'quota' => 4,
                    'qualifications' => 'SMK/Sederajat',
                ],
            ],
        ])->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseMissing('agenda_meetings', ['agenda_id' => $agenda->id]);
        $this->assertDatabaseHas('agenda_guest_visits', ['agenda_id' => $agenda->id, 'has_job_vacancy' => 1]);
        $this->assertDatabaseCount('job_vacancies', 1);

        // Toggle vacancy OFF -> deletes job_vacancies
        $this->actingAs($staff)->put(route('agendas.update', $agenda), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Agenda Tamu Tanpa Lowongan',
            'location' => 'Ruang Tamu',
            'category_id' => $this->tamu->id,
            'guest' => [
                'company_name' => 'PT Contoh Baru',
                'representative_name' => 'Perwakilan',
                'representative_contact' => '0812345',
                'purpose' => 'Kunjungan silaturahmi',
                'has_job_vacancy' => '0',
            ],
        ])->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseCount('job_vacancies', 0);
        $this->assertDatabaseHas('agenda_guest_visits', ['agenda_id' => $agenda->id, 'has_job_vacancy' => 0]);
    }
}

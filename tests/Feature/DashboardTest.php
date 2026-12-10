<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_defaults_to_today_wita_only(): void
    {
        $user = User::factory()->create();
        $cat = Category::create([
            'name' => 'Rapat',
            'slug' => 'rapat',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $today = Carbon::now('Asia/Makassar');

        Agenda::create([
            'user_id' => $user->id,
            'category_id' => $cat->id,
            'title' => 'Agenda Hari Ini WITA',
            'location' => 'Aula BPVP',
            'started_at' => $today->copy()->setTime(10, 0),
        ]);

        Agenda::create([
            'user_id' => $user->id,
            'category_id' => $cat->id,
            'title' => 'Agenda Kemarin',
            'location' => 'Aula BPVP',
            'started_at' => $today->copy()->subDay()->setTime(10, 0),
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Agenda Hari Ini WITA');
        $response->assertDontSee('Agenda Kemarin');
    }

    public function test_dashboard_filters_by_keyword_including_company_name_and_category(): void
    {
        $user = User::factory()->create();
        $rapat = Category::create([
            'name' => 'Rapat',
            'slug' => 'rapat',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $tamu = Category::create([
            'name' => 'Tamu Perusahaan',
            'slug' => 'tamu-perusahaan',
            'form_type' => 'tamu',
            'color' => 'amber',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $today = Carbon::now('Asia/Makassar');

        $a1 = Agenda::create([
            'user_id' => $user->id,
            'category_id' => $tamu->id,
            'title' => 'Kunjungan Rekrutmen',
            'location' => 'Ruang Kemitraan',
            'started_at' => $today->copy()->setTime(9, 0),
        ]);
        $a1->guestVisit()->create([
            'company_name' => 'PT Nusantara Nickel',
            'representative_name' => 'Perwakilan HR',
            'representative_contact' => '0812345678',
            'purpose' => 'Kerjasama',
            'has_job_vacancy' => false,
        ]);

        Agenda::create([
            'user_id' => $user->id,
            'category_id' => $rapat->id,
            'title' => 'Rapat Evaluasi',
            'location' => 'Ruang Rapat',
            'started_at' => $today->copy()->setTime(11, 0),
        ]);

        $response = $this->actingAs($user)->get('/dashboard?q=Nusantara&category_id='.$tamu->id);

        $response->assertOk();
        $response->assertSee('Kunjungan Rekrutmen');
        $response->assertDontSee('Rapat Evaluasi');
    }

    public function test_staff_sees_only_own_agendas_while_admin_sees_all_and_can_open_yesterday(): void
    {
        $admin = User::factory()->admin()->create();
        $staffA = User::factory()->create(['name' => 'Staff Satu']);
        $staffB = User::factory()->create(['name' => 'Staff Dua']);
        $cat = Category::create([
            'name' => 'Kegiatan Lainnya',
            'slug' => 'kegiatan-lainnya',
            'form_type' => 'lainnya',
            'color' => 'emerald',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $today = Carbon::now('Asia/Makassar');
        $yesterday = $today->copy()->subDay();

        Agenda::create([
            'user_id' => $staffA->id,
            'category_id' => $cat->id,
            'title' => 'Agenda Milik Staff Satu',
            'location' => 'Workshop A',
            'started_at' => $today->copy()->setTime(9, 0),
        ]);
        Agenda::create([
            'user_id' => $staffB->id,
            'category_id' => $cat->id,
            'title' => 'Agenda Milik Staff Dua',
            'location' => 'Workshop B',
            'started_at' => $today->copy()->setTime(10, 0),
        ]);
        Agenda::create([
            'user_id' => $staffB->id,
            'category_id' => $cat->id,
            'title' => 'Agenda Kemarin Staff Dua',
            'location' => 'Workshop C',
            'started_at' => $yesterday->copy()->setTime(14, 0),
        ]);

        // Admin sees all staff agendas for today
        $adminAll = $this->actingAs($admin)->get('/dashboard');
        $adminAll->assertOk();
        $adminAll->assertSee('Agenda Milik Staff Satu');
        $adminAll->assertSee('Agenda Milik Staff Dua');

        // Admin opens yesterday on calendar -> sees yesterday's agenda by Staff Dua
        $adminYesterday = $this->actingAs($admin)->get('/dashboard?date='.$yesterday->toDateString());
        $adminYesterday->assertOk();
        $adminYesterday->assertSee('Agenda Kemarin Staff Dua');
        $adminYesterday->assertDontSee('Agenda Milik Staff Satu');

        // Admin filters by staffA
        $adminRes = $this->actingAs($admin)->get('/dashboard?user_id='.$staffA->id);
        $adminRes->assertSee('Agenda Milik Staff Satu');
        $adminRes->assertDontSee('Agenda Milik Staff Dua');

        // StaffA ONLY sees own agendas (even if attempting to pass user_id=staffB)
        $staffRes = $this->actingAs($staffA)->get('/dashboard?user_id='.$staffB->id);
        $staffRes->assertOk();
        $staffRes->assertSee('Agenda Milik Staff Satu');
        $staffRes->assertDontSee('Agenda Milik Staff Dua');
        $staffRes->assertDontSee('name="user_id"', false);

        // StaffA opening yesterday does NOT see StaffB's yesterday agenda
        $staffYesterday = $this->actingAs($staffA)->get('/dashboard?date='.$yesterday->toDateString());
        $staffYesterday->assertOk();
        $staffYesterday->assertDontSee('Agenda Kemarin Staff Dua');
        $staffYesterday->assertSee('Belum ada agenda pada tanggal ini');
    }

    public function test_dashboard_avoids_n_plus_one_queries(): void
    {
        $user = User::factory()->create();
        $cat = Category::create([
            'name' => 'Rapat',
            'slug' => 'rapat',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $today = Carbon::now('Asia/Makassar');
        for ($i = 1; $i <= 12; $i++) {
            Agenda::create([
                'user_id' => $user->id,
                'category_id' => $cat->id,
                'title' => "Rapat Ke-{$i}",
                'location' => 'Ruang Rapat',
                'started_at' => $today->copy()->setTime(8, $i),
            ]);
        }

        DB::enableQueryLog();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Expect bounded eager-loaded query count (far below 12+ N+1 queries)
        $this->assertLessThan(12, $queryCount, "Expected fewer than 12 queries, got {$queryCount}");
    }

    public function test_dashboard_supports_weekly_and_monthly_views(): void
    {
        $user = User::factory()->create();
        $cat = Category::create([
            'name' => 'Rapat',
            'slug' => 'rapat',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $today = Carbon::now('Asia/Makassar');
        Agenda::create([
            'user_id' => $user->id,
            'category_id' => $cat->id,
            'title' => 'Rapat Mingguan BPVP',
            'location' => 'Aula',
            'started_at' => $today->copy()->setTime(10, 0),
            'ended_at' => $today->copy()->setTime(11, 30),
        ]);

        $this->actingAs($user)
            ->get('/dashboard?view=weekly')
            ->assertOk()
            ->assertSee('GMT+8')
            ->assertSee('Rapat Mingguan BPVP');

        $this->actingAs($user)
            ->get('/dashboard?view=monthly')
            ->assertOk()
            ->assertSee('Rapat Mingguan BPVP');
    }
}

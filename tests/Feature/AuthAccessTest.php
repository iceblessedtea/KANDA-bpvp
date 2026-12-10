<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    private function seedDefaultCategory(): Category
    {
        return Category::create([
            'name' => 'Rapat',
            'slug' => 'rapat',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_public_register_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_active_user_can_login_and_update_last_login_at(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_cannot_access_admin_routes(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/categories')->assertForbidden();
    }

    public function test_staff_cannot_view_update_or_delete_another_staff_agenda(): void
    {
        $category = $this->seedDefaultCategory();
        $owner = User::factory()->create(['role' => 'staff']);
        $otherStaff = User::factory()->create(['role' => 'staff']);

        $agenda = Agenda::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Rapat Internal Kejuruan',
            'location' => 'Ruang Rapat 1',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);
        $agenda->meeting()->create([
            'chairperson' => 'Koordinator',
            'participants' => 'Tim A',
            'discussion' => 'Pembahasan rutin',
        ]);

        // Owner can view own agenda and sees Edit button
        $ownerView = $this->actingAs($owner)->get(route('agendas.show', $agenda));
        $ownerView->assertOk();
        $ownerView->assertSee('Edit Agenda');

        // Other staff cannot view, update, or delete (HTTP 403)
        $this->actingAs($otherStaff)->get(route('agendas.show', $agenda))->assertForbidden();

        $this->actingAs($otherStaff)->put(route('agendas.update', $agenda), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Ubah Paksa',
            'location' => 'Ruang X',
            'category_id' => $category->id,
            'meeting' => [
                'chairperson' => 'X',
                'participants' => 'Y',
                'discussion' => 'Z',
            ],
        ])->assertForbidden();

        $this->actingAs($otherStaff)->delete(route('agendas.destroy', $agenda))->assertForbidden();
        $this->assertDatabaseHas('agendas', ['id' => $agenda->id, 'deleted_at' => null]);
    }

    public function test_admin_can_update_and_delete_any_agenda(): void
    {
        $category = $this->seedDefaultCategory();
        $owner = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->admin()->create();

        $agenda = Agenda::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Rapat Awal',
            'location' => 'Ruang Rapat',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);
        $agenda->meeting()->create([
            'chairperson' => 'Pimpinan',
            'participants' => 'Peserta',
            'discussion' => 'Isi rapat',
        ]);

        $this->actingAs($admin)->put(route('agendas.update', $agenda), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Rapat Diperbarui Admin',
            'location' => 'Aula Utama',
            'category_id' => $category->id,
            'meeting' => [
                'chairperson' => 'Pimpinan Baru',
                'participants' => 'Peserta A',
                'discussion' => 'Isi rapat baru',
            ],
        ])->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseHas('agendas', [
            'id' => $agenda->id,
            'title' => 'Rapat Diperbarui Admin',
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)->delete(route('agendas.destroy', $agenda))->assertRedirect();
        $this->assertSoftDeleted('agendas', ['id' => $agenda->id]);
    }

    public function test_user_can_change_own_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('oldpass123')]);

        $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'oldpass123',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('newpass1234', $user->fresh()->password));
    }
}

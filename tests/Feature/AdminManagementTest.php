<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_toggle_and_reset_password_user(): void
    {
        $admin = User::factory()->admin()->create();

        // Create
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Pegawai Baru',
            'email' => 'baru@bpvpkendari.go.id',
            'nip' => '199501012022011001',
            'position' => 'Instruktur Las',
            'role' => 'staff',
            'is_active' => '1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'baru@bpvpkendari.go.id')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->is_active);

        // Toggle inactive
        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $created))->assertRedirect();
        $this->assertFalse($created->fresh()->is_active);

        // Reset password
        $this->actingAs($admin)->patch(route('admin.users.reset-password', $created), [
            'password' => 'resetbaru999',
            'password_confirmation' => 'resetbaru999',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('resetbaru999', $created->fresh()->password));
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertSessionHasErrors('general');

        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'admin',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_used_category_cannot_be_deleted_and_inactive_category_hidden_on_create(): void
    {
        $admin = User::factory()->admin()->create();

        $usedCat = Category::create([
            'name' => 'Rapat Internal',
            'slug' => 'rapat-internal',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $unusedCat = Category::create([
            'name' => 'Kategori Sementara',
            'slug' => 'kategori-sementara',
            'form_type' => 'lainnya',
            'color' => 'slate',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $agenda = Agenda::create([
            'user_id' => $admin->id,
            'category_id' => $usedCat->id,
            'title' => 'Rapat Mingguan',
            'location' => 'Ruang Rapat',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);

        // Used category cannot be deleted
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $usedCat))
            ->assertSessionHasErrors('general');
        $this->assertDatabaseHas('categories', ['id' => $usedCat->id]);

        // Unused category can be deleted
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $unusedCat))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $unusedCat->id]);

        // Deactivate used category -> hidden on create, still visible on old agenda detail
        $this->actingAs($admin)->put(route('admin.categories.update', $usedCat), [
            'name' => 'Rapat Internal',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertFalse($usedCat->fresh()->is_active);

        $this->actingAs($admin)->get(route('agendas.create'))
            ->assertOk()
            ->assertDontSee('id="cat_'.$usedCat->id.'"', false);
        $this->actingAs($admin)->get(route('agendas.show', $agenda))
            ->assertOk()
            ->assertSee('Rapat Internal');
    }
}

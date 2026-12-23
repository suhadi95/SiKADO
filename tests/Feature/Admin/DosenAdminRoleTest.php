<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenAdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_dosen_with_admin_role(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.dosen.store'), [
                'name' => 'Dosen Admin',
                'email' => 'dosenadmin@sikado.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'is_admin' => '1',
            ])
            ->assertRedirect(route('admin.dosen.index'));

        $dosen = User::query()->where('email', 'dosenadmin@sikado.test')->firstOrFail();

        $this->assertTrue($dosen->isDosen());
        $this->assertTrue($dosen->isAdmin());
        $this->assertTrue($dosen->is_admin);

        $this->actingAs($admin)
            ->put(route('admin.dosen.update', $dosen), [
                'name' => 'Dosen Admin',
                'email' => 'dosenadmin@sikado.test',
                'is_active' => '1',
                'is_admin' => '0',
            ])
            ->assertRedirect(route('admin.dosen.index'));

        $dosen->refresh();
        $this->assertTrue($dosen->isDosen());
        $this->assertFalse($dosen->isAdmin());
        $this->assertFalse($dosen->is_admin);
    }

    public function test_dosen_with_admin_role_can_access_both_dosen_and_admin_features(): void
    {
        $dualUser = User::factory()->create([
            'role' => UserRole::Dosen,
            'is_admin' => true,
            'is_active' => true,
            'drive_root_folder_id' => 'root-123',
            'drive_connection_status' => 'terhubung',
        ]);

        $this->actingAs($dualUser)->get(route('dashboard'))->assertOk();
        $this->actingAs($dualUser)->get(route('admin.incomplete.index'))->assertOk();
        $this->actingAs($dualUser)->get(route('admin.dosen.index'))->assertOk();
        $this->actingAs($dualUser)->get(route('admin.settings.index'))->assertOk();

        // Pastikan tetap tampil di daftar Kelola Dosen
        $this->actingAs($dualUser)
            ->get(route('admin.dosen.index'))
            ->assertSee($dualUser->name)
            ->assertSee('Admin');
    }

    public function test_regular_dosen_still_cannot_access_admin_routes(): void
    {
        $dosen = User::factory()->create([
            'role' => UserRole::Dosen,
            'is_admin' => false,
            'is_active' => true,
        ]);

        $this->actingAs($dosen)->get(route('admin.dosen.index'))->assertForbidden();
        $this->actingAs($dosen)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($dosen)->get(route('admin.incomplete.index'))->assertForbidden();
    }
}

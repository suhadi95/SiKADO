<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuarterFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function createConnectedDosen(): User
    {
        return User::factory()->create([
            'role' => UserRole::Dosen,
            'is_active' => true,
            'drive_root_folder_id' => 'root-folder-123',
            'drive_connection_status' => 'terhubung',
        ]);
    }

    protected function seedQuarterActivities(User $user): void
    {
        $category = Category::query()->create([
            'user_id' => $user->id,
            'name' => 'Penelitian',
            'color' => '#2563EB',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $dates = [
            'Kegiatan TW 1' => '2026-02-15',
            'Kegiatan TW 2' => '2026-05-10',
            'Kegiatan TW 3' => '2026-08-20',
            'Kegiatan TW 4' => '2026-11-05',
            'Kegiatan TW 1 Tahun Lalu' => '2025-01-25',
        ];

        foreach ($dates as $name => $date) {
            Activity::query()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'activity_date' => $date,
                'name' => $name,
                'requires_evidence' => true,
            ]);
        }
    }

    public function test_dashboard_filters_activities_by_quarter_and_year(): void
    {
        $dosen = $this->createConnectedDosen();
        $this->seedQuarterActivities($dosen);

        $response = $this->actingAs($dosen)->get(route('dashboard', [
            'quarter' => 2,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertSee('Kegiatan TW 2');
        $response->assertDontSee('Kegiatan TW 1');
        $response->assertDontSee('Kegiatan TW 3');
        $response->assertDontSee('Kegiatan TW 4');
    }

    public function test_history_filters_activities_and_shows_quarter_period_label(): void
    {
        $dosen = $this->createConnectedDosen();
        $this->seedQuarterActivities($dosen);

        $response = $this->actingAs($dosen)->get(route('history', [
            'quarter' => 1,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertSee('Triwulan 1 2026 (Jan–Mar)');
        $response->assertSee('Kegiatan TW 1');
        $response->assertDontSee('Kegiatan TW 1 Tahun Lalu');
        $response->assertDontSee('Kegiatan TW 2');
    }

    public function test_invalid_quarter_value_is_ignored(): void
    {
        $dosen = $this->createConnectedDosen();
        $this->seedQuarterActivities($dosen);

        $response = $this->actingAs($dosen)->get(route('history', [
            'quarter' => 9,
        ]));

        $response->assertOk();
        $response->assertSee('Kegiatan TW 1');
        $response->assertSee('Kegiatan TW 4');
    }

    public function test_admin_incomplete_page_filters_by_quarter(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        $dosen = $this->createConnectedDosen();
        $this->seedQuarterActivities($dosen);

        $response = $this->actingAs($admin)->get(route('admin.incomplete.index', [
            'quarter' => 4,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertSee('Kegiatan TW 4');
        $response->assertDontSee('Kegiatan TW 1');
        $response->assertDontSee('Kegiatan TW 2');
        $response->assertDontSee('Kegiatan TW 3');
    }
}

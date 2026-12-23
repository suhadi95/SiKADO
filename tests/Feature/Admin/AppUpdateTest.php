<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use App\Services\AppUpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class AppUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    protected function createDosen(): User
    {
        return User::factory()->create([
            'role' => UserRole::Dosen,
            'is_active' => true,
        ]);
    }

    public function test_non_admin_cannot_access_github_update_endpoints(): void
    {
        $dosen = $this->createDosen();

        $this->actingAs($dosen)
            ->put(route('admin.settings.github.update'), [
                'github_repo' => 'suhadi95/SiKADO',
                'github_branch' => 'main',
            ])
            ->assertForbidden();

        $this->actingAs($dosen)
            ->post(route('admin.settings.updates.check'))
            ->assertForbidden();

        $this->actingAs($dosen)
            ->post(route('admin.settings.updates.deploy'))
            ->assertForbidden();
    }

    public function test_admin_can_view_and_update_github_configuration(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Pembaruan Aplikasi (GitHub)');

        $this->actingAs($admin)
            ->put(route('admin.settings.github.update'), [
                'github_repo' => 'suhadi95/SiKADO',
                'github_branch' => 'main',
                'github_token' => 'ghp_secret_token_123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('suhadi95/SiKADO', Setting::getValue(AppUpdateService::KEY_GITHUB_REPO));
        $this->assertSame('main', Setting::getValue(AppUpdateService::KEY_GITHUB_BRANCH));
        $this->assertSame('ghp_secret_token_123', Setting::getEncrypted(AppUpdateService::KEY_GITHUB_TOKEN));

        $this->actingAs($admin)
            ->put(route('admin.settings.github.update'), [
                'github_repo' => 'suhadi95/SiKADO',
                'github_branch' => 'main',
                'clear_github_token' => '1',
            ])
            ->assertRedirect();

        $this->assertNull(Setting::getEncrypted(AppUpdateService::KEY_GITHUB_TOKEN));
    }

    public function test_admin_can_check_for_updates_from_github(): void
    {
        $admin = $this->createAdmin();
        Setting::setValue(AppUpdateService::KEY_CURRENT_COMMIT, '1111111111111111111111111111111111111111');

        Http::fake([
            'https://api.github.com/repos/suhadi95/SiKADO/commits/*' => Http::response([
                'sha' => 'abcdef1234567890abcdef1234567890abcdef12',
                'commit' => [
                    'message' => "feat: fitur baru\n\ndetail perubahan",
                    'committer' => [
                        'date' => '2026-12-23T07:00:00Z',
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.settings.updates.check'))
            ->assertRedirect()
            ->assertSessionHas('success', 'Pembaruan tersedia: abcdef1 (feat: fitur baru).');

        $this->assertSame(
            'abcdef1234567890abcdef1234567890abcdef12',
            Setting::getValue(AppUpdateService::KEY_LATEST_COMMIT)
        );
        $this->assertSame('feat: fitur baru', Setting::getValue(AppUpdateService::KEY_LATEST_COMMIT_MESSAGE));
    }

    public function test_deploy_updates_app_files_and_preserves_env_vendor_and_cpanel_public_files(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Ekstensi ZipArchive tidak tersedia.');
        }

        $sandbox = storage_path('framework/testing/deploy_sandbox_'.uniqid());
        $zipFile = storage_path('framework/testing/release_'.uniqid().'.zip');

        File::ensureDirectoryExists($sandbox.'/app');
        File::ensureDirectoryExists($sandbox.'/vendor');
        File::ensureDirectoryExists($sandbox.'/storage');
        File::ensureDirectoryExists($sandbox.'/public/storage');
        File::ensureDirectoryExists($sandbox.'/bootstrap/cache');
        File::put($sandbox.'/.env', 'APP_KEY=base64:preserved_secret');
        File::put($sandbox.'/vendor/autoload.php', '<?php // preserved vendor');
        File::put($sandbox.'/storage/keep.txt', 'preserved storage');
        File::put($sandbox.'/public/.htaccess', '# preserved cpanel htaccess');
        File::put($sandbox.'/public/storage/avatar.txt', 'preserved symlink content');
        File::put($sandbox.'/app/OldFile.php', '<?php // should be removed');
        File::put($sandbox.'/composer.lock', '{"hash":"old"}');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $prefix = 'suhadi95-SiKADO-9999999/';
        $zip->addFromString($prefix.'artisan', '#!/usr/bin/env php');
        $zip->addFromString($prefix.'composer.json', '{"name":"suhadi95/sikado"}');
        $zip->addFromString($prefix.'composer.lock', '{"hash":"new"}');
        $zip->addFromString($prefix.'app/NewFile.php', '<?php // updated');
        $zip->addFromString($prefix.'public/index.php', '<?php // updated index');
        $zip->addFromString($prefix.'public/.htaccess', '# should not overwrite');
        $zip->close();

        $zipBinary = File::get($zipFile);
        File::delete($zipFile);

        Http::fake([
            'https://api.github.com/repos/suhadi95/SiKADO/commits/*' => Http::response([
                'sha' => '9999999888888887777777666666655555544444',
                'commit' => [
                    'message' => 'chore: release baru',
                    'committer' => ['date' => '2026-12-23T07:30:00Z'],
                ],
            ], 200),
            'https://api.github.com/repos/suhadi95/SiKADO/zipball/*' => Http::response($zipBinary, 200, [
                'Content-Type' => 'application/zip',
            ]),
        ]);

        try {
            $result = app(AppUpdateService::class)->deploy($sandbox);

            $this->assertSame('9999999', $result['short_sha']);
            $this->assertTrue($result['composer_changed']);

            $this->assertFileExists($sandbox.'/app/NewFile.php');
            $this->assertFileDoesNotExist($sandbox.'/app/OldFile.php');
            $this->assertSame('<?php // updated index', File::get($sandbox.'/public/index.php'));

            // Preserved files
            $this->assertSame('APP_KEY=base64:preserved_secret', File::get($sandbox.'/.env'));
            $this->assertSame('<?php // preserved vendor', File::get($sandbox.'/vendor/autoload.php'));
            $this->assertSame('preserved storage', File::get($sandbox.'/storage/keep.txt'));
            $this->assertSame('# preserved cpanel htaccess', File::get($sandbox.'/public/.htaccess'));
            $this->assertSame('preserved symlink content', File::get($sandbox.'/public/storage/avatar.txt'));
        } finally {
            File::deleteDirectory($sandbox);
        }
    }
}

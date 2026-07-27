<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DefaultCategoryService;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $service = app(DefaultCategoryService::class);

        User::query()
            ->where('role', UserRole::Dosen)
            ->each(fn (User $user) => $service->seedFor($user));
    }
}

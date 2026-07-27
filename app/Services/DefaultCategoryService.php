<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;

class DefaultCategoryService
{
    /**
     * @return list<array{name: string, color: string, sort_order: int}>
     */
    public function defaults(): array
    {
        return [
            ['name' => 'Pendidikan dan Pengajaran', 'color' => '#2563EB', 'sort_order' => 1],
            ['name' => 'Penelitian', 'color' => '#7C3AED', 'sort_order' => 2],
            ['name' => 'Pengabdian kepada Masyarakat', 'color' => '#059669', 'sort_order' => 3],
            ['name' => 'Penunjang', 'color' => '#D97706', 'sort_order' => 4],
            ['name' => 'Tugas Tambahan', 'color' => '#DC2626', 'sort_order' => 5],
            ['name' => 'Kegiatan Lainnya', 'color' => '#64748B', 'sort_order' => 6],
        ];
    }

    public function seedFor(User $user): void
    {
        foreach ($this->defaults() as $category) {
            Category::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'name' => $category['name'],
                ],
                [
                    'color' => $category['color'],
                    'sort_order' => $category['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}

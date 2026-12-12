<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Support\Facades\DB;

class ContentRepository
{
    public function settings(): array
    {
        return DB::table('settings')->pluck('value', 'key')->all();
    }

    public function one(string $query, array $params = []): ?array
    {
        $v = DB::selectOne($query, $params);

        return $v ? (array) $v : null;
    }

    public function projects(bool $public = true): array
    {
        $q = Project::query()->leftJoin('categories', 'categories.id', '=', 'projects.category_id')->select('projects.*', 'categories.name as category', 'categories.slug as category_slug', 'categories.name_en as category_en');
        if ($public) {
            $q->published();
        }

        $items = $q->orderByDesc('featured')->orderBy('sort_order')->orderByDesc('projects.id')->get()->toArray();

        return array_map([Presentation::class, 'localized'], $items);
    }

    public function saveSettings(array $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value ?? '', 'updated_at' => now()]);
            }
        });
    }
}

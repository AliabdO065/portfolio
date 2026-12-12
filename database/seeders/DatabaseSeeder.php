<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Project;
use App\Services\EnglishContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(resource_path('data/initial.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($data['settings'] as $key => $value) {
            DB::table('settings')->insertOrIgnore(['key' => $key, 'value' => $value]);
        }
        foreach ($data['categories'] as $c) {
            Category::firstOrCreate(['slug' => $c['slug']], collect($c)->only(['name', 'sort_order'])->all());
        }
        if (app()->environment('local')) {
            foreach ($data['projects'] as $p) {
                unset($p['id']);
                $p['project_type'] = 'demo';
                Project::firstOrCreate(['slug' => $p['slug']], $p);
            }
        }
        app(EnglishContent::class)->seed();
    }
}

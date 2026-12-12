<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class EnglishContent
{
    public function seed(): void
    {
        $data = json_decode(file_get_contents(resource_path('data/english.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($data) {
            foreach ($data['settings'] as $key => $text) {
                $current = DB::table('settings')->where('key', $key)->value('value');
                if ($current === $text['ar'] && ! DB::table('settings')->where('key', $key.'_en')->exists()) {
                    DB::table('settings')->insert(['key' => $key.'_en', 'value' => $text['en']]);
                }
            }
            foreach ($data['projects'] as $slug => $text) {
                $project = Project::where('slug', $slug)->first();
                if ($project) {
                    $translations = $project->translations ?? [];
                    if (! isset($translations['en'])) {
                        $translations['en'] = $text;
                        $project->translations = $translations;
                        $project->save();
                    }
                }
            }
            foreach ($data['categories'] as $slug => $name) {
                Category::where('slug', $slug)->whereNull('name_en')->update(['name_en' => $name]);
            }
        });
    }
}

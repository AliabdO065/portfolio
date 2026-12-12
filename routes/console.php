<?php

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

Artisan::command('portfolio:admin', function () {
    $data = ['name' => $this->ask('Administrator name'), 'email' => $this->ask('Administrator email'), 'password' => $this->secret('Password (12+ characters with letters and digits)')];
    $v = validator($data, ['name' => 'required|string|max:120', 'email' => 'required|email|max:200|unique:users,email', 'password' => ['required', 'max:72', Password::min(12)->letters()->numbers()]]);
    if ($v->fails()) {
        $this->error(implode(PHP_EOL, $v->errors()->all()));

        return 1;
    }
    $u = new User($data);
    $u->is_admin = true;
    $u->save();
    $this->info('Administrator created. Password is not printed.');

    return 0;
});
Artisan::command('portfolio:import-legacy {path?}', function () {
    $path = $this->argument('path') ?: config('portfolio.legacy_database');
    foreach (['users', 'settings', 'categories', 'projects', 'messages'] as $table) {
        if (DB::table($table)->exists()) {
            $this->error('Target must be empty. Import refuses to overwrite existing data.');

            return 1;
        }
    }
    if (! is_file($path)) {
        $this->error('Legacy SQLite source not found.');

        return 1;
    }
    $source = new PDO('sqlite:'.$path);
    $source->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $report = [];
    DB::transaction(function () use ($source, &$report) {
        foreach (['users', 'settings', 'categories', 'projects', 'messages'] as $table) {
            $rows = $source->query('SELECT * FROM '.$table)->fetchAll();
            $report[$table] = count($rows);
            foreach ($rows as $row) {
                if ($table === 'users') {
                    $row['is_admin'] = true;
                    $row['created_at'] = now();
                    $row['updated_at'] = now();
                }
                if ($table === 'projects') {
                    $row['project_type'] = 'demo';
                    foreach (['created_at', 'updated_at'] as $key) {
                        $row[$key] = Carbon::parse($row[$key])->utc()->format('Y-m-d H:i:s');
                    }
                }
                if ($table === 'messages') {
                    $row['created_at'] = Carbon::parse($row['created_at'])->utc()->format('Y-m-d H:i:s');
                    $row['updated_at'] = $row['created_at'];
                }
                if ($table === 'categories') {
                    $row['created_at'] = now();
                    $row['updated_at'] = now();
                }
                if ($table === 'settings' && $row['key'] === 'hero_title' && $row['value'] === "فكرتك،\nفي أحسن صورة.") {
                    $row['value'] = 'أهلًا بيك في مساحتي';
                }
                DB::table($table)->insert($row);
            }
        }
        DB::table('settings')->insertOrIgnore(['key' => 'portrait', 'value' => '']);
    });
    foreach ($report as $table => $total) {
        $this->line($table.': '.$total.' imported');
    }$this->info('Import complete. Password hashes, project IDs and image paths preserved. Source SQLite was read only.');

    return 0;
});

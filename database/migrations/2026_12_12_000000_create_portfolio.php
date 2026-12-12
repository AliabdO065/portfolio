<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 200)->unique();
            $t->string('password');
            $t->boolean('is_admin')->default(false);
            $t->unsignedInteger('session_version')->default(1);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 100)->primary();
            $t->text('value');
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('slug', 100)->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('title', 180);
            $t->string('slug', 160)->unique();
            $t->string('excerpt', 350);
            $t->text('body');
            $t->string('client', 120)->default('');
            $t->string('location', 100)->default('');
            $t->string('year', 4)->default('');
            $t->string('technologies', 350)->default('');
            $t->text('url');
            $t->text('github_url');
            $t->string('image')->default('');
            $t->string('image_alt', 250)->default('');
            $t->enum('project_type', ['live', 'demo'])->default('demo');
            $t->enum('status', ['draft', 'published'])->default('draft');
            $t->boolean('featured')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->string('seo_title', 100)->default('');
            $t->string('seo_description', 300)->default('');
            $t->timestamps();
            $t->index(['status', 'featured', 'sort_order']);
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 200);
            $t->string('service', 120)->default('');
            $t->text('body');
            $t->boolean('is_read')->default(false)->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['messages', 'projects', 'categories', 'settings', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

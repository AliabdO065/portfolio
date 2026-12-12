<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', fn (Blueprint $t) => $t->json('translations')->nullable());
        Schema::table('categories', fn (Blueprint $t) => $t->string('name_en', 80)->nullable());
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $t) => $t->dropColumn('translations'));
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('name_en'));
    }
};

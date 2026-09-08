<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Converts scalar text columns to JSON so they can hold per-locale
// translations via spatie/laravel-translatable ({"en": "...", "ko": "..."}).
// Existing plain-text values are wrapped as {"en": "<old value>"} before the
// column type changes, so no content is lost.
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private array $columns = [
        'destinations' => ['name', 'description'],
        'categories' => ['name', 'description'],
        'difficulty_levels' => ['name', 'description'],
        'guides' => ['bio'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_OBJECT('en', `{$column}`) where `{$column}` is not null");
            }
        }

        Schema::table('destinations', function (Blueprint $table) {
            $table->json('name')->change();
            $table->json('description')->nullable()->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->json('name')->change();
            $table->json('description')->nullable()->change();
        });

        Schema::table('difficulty_levels', function (Blueprint $table) {
            $table->json('name')->change();
            $table->json('description')->nullable()->change();
        });

        Schema::table('guides', function (Blueprint $table) {
            $table->json('bio')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->string('name', 150)->change();
            $table->text('description')->nullable()->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name', 150)->change();
            $table->text('description')->nullable()->change();
        });

        Schema::table('difficulty_levels', function (Blueprint $table) {
            $table->string('name', 50)->change();
            $table->string('description', 255)->nullable()->change();
        });

        Schema::table('guides', function (Blueprint $table) {
            $table->text('bio')->nullable()->change();
        });

        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_UNQUOTE(JSON_EXTRACT(`{$column}`, '$.en')) where `{$column}` is not null");
            }
        }
    }
};

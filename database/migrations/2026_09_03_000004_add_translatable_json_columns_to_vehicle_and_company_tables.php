<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// See 2026_09_03_000001_add_translatable_json_columns_to_taxonomy_tables.php
// for the rationale. `name`/`address` are left untouched (vehicle names and
// the company name/address don't get translated).
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private array $columns = [
        'vehicle_types' => ['description'],
        'vehicles' => ['short_description', 'description'],
        'company_settings' => ['short_detail'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_OBJECT('en', `{$column}`) where `{$column}` is not null");
            }
        }

        Schema::table('vehicle_types', function (Blueprint $table) {
            $table->json('description')->nullable()->change();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->json('short_description')->nullable()->change();
            $table->json('description')->nullable()->change();
        });

        Schema::table('company_settings', function (Blueprint $table) {
            $table->json('short_detail')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_types', function (Blueprint $table) {
            $table->string('description', 255)->nullable()->change();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('short_description', 500)->nullable()->change();
            $table->text('description')->nullable()->change();
        });

        Schema::table('company_settings', function (Blueprint $table) {
            $table->string('short_detail', 500)->nullable()->change();
        });

        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_UNQUOTE(JSON_EXTRACT(`{$column}`, '$.en')) where `{$column}` is not null");
            }
        }
    }
};

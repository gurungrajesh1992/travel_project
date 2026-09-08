<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// See 2026_09_03_000001_add_translatable_json_columns_to_taxonomy_tables.php
// for the rationale. Covers tours plus its child content tables.
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private array $columns = [
        'tours' => ['title', 'short_description', 'full_description', 'meta_title', 'meta_description'],
        'tour_highlights' => ['highlight_text'],
        'tour_itineraries' => ['area', 'detail_itinerary'],
        'tour_cost_details' => ['detail_text'],
        'tour_media' => ['caption'],
        'tour_faqs' => ['question', 'answer'],
        'tour_itinerary_media' => ['caption'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_OBJECT('en', `{$column}`) where `{$column}` is not null");
            }
        }

        Schema::table('tours', function (Blueprint $table) {
            $table->json('title')->change();
            $table->json('short_description')->nullable()->change();
            $table->json('full_description')->nullable()->change();
            $table->json('meta_title')->nullable()->change();
            $table->json('meta_description')->nullable()->change();
        });

        Schema::table('tour_highlights', function (Blueprint $table) {
            $table->json('highlight_text')->change();
        });

        Schema::table('tour_itineraries', function (Blueprint $table) {
            $table->json('area')->change();
            $table->json('detail_itinerary')->nullable()->change();
        });

        Schema::table('tour_cost_details', function (Blueprint $table) {
            $table->json('detail_text')->change();
        });

        Schema::table('tour_media', function (Blueprint $table) {
            $table->json('caption')->nullable()->change();
        });

        Schema::table('tour_faqs', function (Blueprint $table) {
            $table->json('question')->change();
            $table->json('answer')->change();
        });

        Schema::table('tour_itinerary_media', function (Blueprint $table) {
            $table->json('caption')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('title')->change();
            $table->string('short_description', 500)->nullable()->change();
            $table->longText('full_description')->nullable()->change();
            $table->string('meta_title')->nullable()->change();
            $table->string('meta_description', 500)->nullable()->change();
        });

        Schema::table('tour_highlights', function (Blueprint $table) {
            $table->string('highlight_text')->change();
        });

        Schema::table('tour_itineraries', function (Blueprint $table) {
            $table->string('area')->change();
            $table->text('detail_itinerary')->nullable()->change();
        });

        Schema::table('tour_cost_details', function (Blueprint $table) {
            $table->string('detail_text')->change();
        });

        Schema::table('tour_media', function (Blueprint $table) {
            $table->string('caption')->nullable()->change();
        });

        Schema::table('tour_faqs', function (Blueprint $table) {
            $table->string('question')->change();
            $table->text('answer')->change();
        });

        Schema::table('tour_itinerary_media', function (Blueprint $table) {
            $table->string('caption')->nullable()->change();
        });

        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_UNQUOTE(JSON_EXTRACT(`{$column}`, '$.en')) where `{$column}` is not null");
            }
        }
    }
};

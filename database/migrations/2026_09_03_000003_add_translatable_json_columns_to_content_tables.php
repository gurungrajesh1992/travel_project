<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// See 2026_09_03_000001_add_translatable_json_columns_to_taxonomy_tables.php
// for the rationale. Covers blog, pages, faq, gallery and banner content.
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private array $columns = [
        'blog_categories' => ['name'],
        'blog_posts' => ['title', 'excerpt', 'content', 'meta_title', 'meta_description'],
        'pages' => ['title', 'content', 'meta_title', 'meta_description'],
        'faq_categories' => ['name'],
        'faqs' => ['question', 'answer'],
        'gallery_categories' => ['name'],
        'gallery_items' => ['caption'],
        'banners' => ['title'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_OBJECT('en', `{$column}`) where `{$column}` is not null");
            }
        }

        Schema::table('blog_categories', function (Blueprint $table) {
            $table->json('name')->change();
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->json('title')->change();
            $table->json('excerpt')->nullable()->change();
            $table->json('content')->change();
            $table->json('meta_title')->nullable()->change();
            $table->json('meta_description')->nullable()->change();
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->json('title')->change();
            $table->json('content')->nullable()->change();
            $table->json('meta_title')->nullable()->change();
            $table->json('meta_description')->nullable()->change();
        });

        Schema::table('faq_categories', function (Blueprint $table) {
            $table->json('name')->change();
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->json('question')->change();
            $table->json('answer')->change();
        });

        Schema::table('gallery_categories', function (Blueprint $table) {
            $table->json('name')->change();
        });

        Schema::table('gallery_items', function (Blueprint $table) {
            $table->json('caption')->nullable()->change();
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->json('title')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('blog_categories', function (Blueprint $table) {
            $table->string('name', 100)->change();
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('title')->change();
            $table->string('excerpt', 500)->nullable()->change();
            $table->longText('content')->change();
            $table->string('meta_title')->nullable()->change();
            $table->string('meta_description', 500)->nullable()->change();
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->string('title')->change();
            $table->longText('content')->nullable()->change();
            $table->string('meta_title')->nullable()->change();
            $table->string('meta_description', 500)->nullable()->change();
        });

        Schema::table('faq_categories', function (Blueprint $table) {
            $table->string('name', 100)->change();
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->string('question')->change();
            $table->text('answer')->change();
        });

        Schema::table('gallery_categories', function (Blueprint $table) {
            $table->string('name', 100)->change();
        });

        Schema::table('gallery_items', function (Blueprint $table) {
            $table->string('caption')->nullable()->change();
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->string('title')->nullable()->change();
        });

        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("update `{$table}` set `{$column}` = JSON_UNQUOTE(JSON_EXTRACT(`{$column}`, '$.en')) where `{$column}` is not null");
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pages') && ! Schema::hasColumn('pages', 'seo')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->json('seo')->nullable()->after('draft_content');
            });
        }

        if (Schema::hasTable('posts') && ! Schema::hasColumn('posts', 'seo')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->json('seo')->nullable()->after('body');
            });
        }

        if (Schema::hasTable('categories') && ! Schema::hasColumn('categories', 'seo')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->json('seo')->nullable()->after('description');
            });
        }

        if (Schema::hasTable('brands') && ! Schema::hasColumn('brands', 'default_og_image_id')) {
            Schema::table('brands', function (Blueprint $table) {
                $table->string('default_og_image_id', 36)->nullable()->after('favicon_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pages') && Schema::hasColumn('pages', 'seo')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropColumn('seo');
            });
        }

        if (Schema::hasTable('posts') && Schema::hasColumn('posts', 'seo')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('seo');
            });
        }

        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'seo')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('seo');
            });
        }

        if (Schema::hasTable('brands') && Schema::hasColumn('brands', 'default_og_image_id')) {
            Schema::table('brands', function (Blueprint $table) {
                $table->dropColumn('default_og_image_id');
            });
        }
    }
};

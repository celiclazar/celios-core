<?php

use Celios\Core\Models\Category;
use Celios\Core\Models\CmsSlug;
use Celios\Core\Models\Document;
use Celios\Core\Models\DocumentCategory;
use Celios\Core\Models\Page;
use Celios\Core\Models\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_slugs')) {
            Schema::create('cms_slugs', function (Blueprint $table) {
                $table->id();
                $table->string('sluggable_type', 150);
                $table->unsignedBigInteger('sluggable_id');
                $table->string('locale', 16);
                $table->string('slug', 191);
                $table->timestamps();

                $table->unique(['sluggable_type', 'locale', 'slug'], 'cms_slugs_unique_lookup');
                $table->index(['sluggable_type', 'sluggable_id'], 'cms_slugs_model_idx');
                $table->index(['sluggable_type', 'slug'], 'cms_slugs_slug_idx');
            });
        }

        if (Schema::hasTable('pages') && ! Schema::hasIndex('pages', 'pages_visible_type_idx')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->index(['is_visible', 'type'], 'pages_visible_type_idx');
            });
        }

        if (Schema::hasTable('posts') && ! Schema::hasIndex('posts', 'posts_published_idx')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->index(['is_published', 'published_at'], 'posts_published_idx');
            });
        }

        // Backfill pre-existing records across all translatable slug models
        CmsSlug::backfillTable('pages', Page::class);
        CmsSlug::backfillTable('posts', Post::class);
        CmsSlug::backfillTable('categories', Category::class);
        CmsSlug::backfillTable('documents', Document::class);
        CmsSlug::backfillTable('document_categories', DocumentCategory::class);
    }

    public function down(): void
    {
        if (Schema::hasTable('pages') && Schema::hasIndex('pages', 'pages_visible_type_idx')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropIndex('pages_visible_type_idx');
            });
        }

        if (Schema::hasTable('posts') && Schema::hasIndex('posts', 'posts_published_idx')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropIndex('posts_published_idx');
            });
        }

        Schema::dropIfExists('cms_slugs');
    }
};

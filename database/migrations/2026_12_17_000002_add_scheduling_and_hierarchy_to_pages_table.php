<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        Schema::table('pages', function (Blueprint $table) {
            if (! Schema::hasColumn('pages', 'parent_id')) {
                $table->foreignId('parent_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('pages')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('pages', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('is_visible');
            }

            if (! Schema::hasColumn('pages', 'unpublished_at')) {
                $table->timestamp('unpublished_at')->nullable()->after('published_at');
            }

            $table->index(['is_visible', 'published_at', 'unpublished_at'], 'pages_publish_window_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex('pages_publish_window_idx');

            if (Schema::hasColumn('pages', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }

            if (Schema::hasColumn('pages', 'unpublished_at')) {
                $table->dropColumn('unpublished_at');
            }

            if (Schema::hasColumn('pages', 'published_at')) {
                $table->dropColumn('published_at');
            }
        });
    }
};

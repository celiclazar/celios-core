<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Widen avatar URL columns so long OAuth provider URLs (Google/Microsoft) never truncate or fail
        if (Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'avatar_url')) {
            Schema::table('social_accounts', function (Blueprint $table) {
                $table->text('avatar_url')->nullable()->change();
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'avatar')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('avatar')->nullable()->change();
            });
        }

        // Add missing filter & foreign-key indexes for PostgreSQL / high-traffic queries
        if (Schema::hasTable('posts')) {
            if (! Schema::hasIndex('posts', 'posts_is_published_published_at_idx')) {
                Schema::table('posts', function (Blueprint $table) {
                    $table->index(['is_published', 'published_at'], 'posts_is_published_published_at_idx');
                });
            }
            if (! Schema::hasIndex('posts', 'posts_category_id_idx')) {
                Schema::table('posts', function (Blueprint $table) {
                    $table->index('category_id', 'posts_category_id_idx');
                });
            }
            if (! Schema::hasIndex('posts', 'posts_author_id_idx')) {
                Schema::table('posts', function (Blueprint $table) {
                    $table->index('author_id', 'posts_author_id_idx');
                });
            }
        }

        if (Schema::hasTable('documents')) {
            if (! Schema::hasIndex('documents', 'documents_is_published_published_at_idx')) {
                Schema::table('documents', function (Blueprint $table) {
                    $table->index(['is_published', 'published_at'], 'documents_is_published_published_at_idx');
                });
            }
            if (! Schema::hasIndex('documents', 'documents_category_id_idx')) {
                Schema::table('documents', function (Blueprint $table) {
                    $table->index('category_id', 'documents_category_id_idx');
                });
            }
            if (! Schema::hasIndex('documents', 'documents_access_level_idx')) {
                Schema::table('documents', function (Blueprint $table) {
                    $table->index('access_level', 'documents_access_level_idx');
                });
            }
        }

        if (Schema::hasTable('form_submissions')) {
            if (! Schema::hasIndex('form_submissions', 'form_submissions_form_id_is_read_idx')) {
                Schema::table('form_submissions', function (Blueprint $table) {
                    $table->index(['form_id', 'is_read'], 'form_submissions_form_id_is_read_idx');
                });
            }
        }

        if (Schema::hasTable('pages')) {
            if (! Schema::hasIndex('pages', 'pages_is_visible_type_idx')) {
                Schema::table('pages', function (Blueprint $table) {
                    $table->index(['is_visible', 'type'], 'pages_is_visible_type_idx');
                });
            }
        }
    }

    public function down(): void
    {
        $indexes = [
            'posts' => ['posts_is_published_published_at_idx', 'posts_category_id_idx', 'posts_author_id_idx'],
            'documents' => ['documents_is_published_published_at_idx', 'documents_category_id_idx', 'documents_access_level_idx'],
            'form_submissions' => ['form_submissions_form_id_is_read_idx'],
            'pages' => ['pages_is_visible_type_idx'],
        ];

        foreach ($indexes as $tableName => $indexNames) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            foreach ($indexNames as $indexName) {
                if (Schema::hasIndex($tableName, $indexName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                        $table->dropIndex($indexName);
                    });
                }
            }
        }
    }
};

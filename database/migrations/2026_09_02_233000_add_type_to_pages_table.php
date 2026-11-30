<?php

use Celios\Core\Enums\PageType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('type')->default(PageType::STANDARD->value)->after('slug')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('pages', 'pages_visible_type_idx')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropIndex('pages_visible_type_idx');
            });
        }

        if (Schema::hasIndex('pages', ['type'])) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropIndex(['type']);
            });
        }

        if (Schema::hasColumn('pages', 'type')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};

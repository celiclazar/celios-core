<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasIndex('pages', ['slug'], 'unique')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropUnique(['slug']);
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE "pages" ALTER COLUMN "slug" TYPE json USING CASE WHEN "slug" IS NULL THEN NULL WHEN left(btrim("slug"::text), 1) IN (\'{\', \'[\') THEN "slug"::json ELSE json_build_object(\'sr\', "slug") END'
            );

            return;
        }

        Schema::table('pages', function (Blueprint $table) {
            $table->json('slug')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "pages" ALTER COLUMN "slug" TYPE varchar(255) USING "slug"::text');
        } else {
            Schema::table('pages', function (Blueprint $table) {
                $table->string('slug')->change();
            });
        }

        if (! Schema::hasIndex('pages', ['slug'], 'unique')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->unique('slug');
            });
        }
    }
};

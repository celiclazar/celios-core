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
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE "pages" ALTER COLUMN "title" TYPE json USING CASE WHEN "title" IS NULL THEN NULL WHEN left(btrim("title"::text), 1) IN (\'{\', \'[\') THEN "title"::json ELSE json_build_object(\'sr\', "title") END'
            );
            DB::statement('ALTER TABLE "pages" ALTER COLUMN "title" DROP NOT NULL');

            return;
        }

        Schema::table('pages', function (Blueprint $table) {
            $table->json('title')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "pages" ALTER COLUMN "title" TYPE varchar(255) USING "title"::text');

            return;
        }

        Schema::table('pages', function (Blueprint $table) {
            $table->string('title')->nullable()->change();
        });
    }
};

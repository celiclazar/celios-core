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
            DB::statement('ALTER TABLE "posts" ALTER COLUMN "featured_image_id" TYPE varchar(36) USING "featured_image_id"::varchar(36)');

            return;
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->string('featured_image_id', 36)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "posts" ALTER COLUMN "featured_image_id" TYPE bigint USING CASE WHEN "featured_image_id" ~ \'^[0-9]+$\' THEN "featured_image_id"::bigint ELSE NULL END');

            return;
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->unsignedBigInteger('featured_image_id')->nullable()->change();
        });
    }
};

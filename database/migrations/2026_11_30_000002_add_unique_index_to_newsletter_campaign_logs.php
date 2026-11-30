<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('newsletter_campaign_logs')) {
            return;
        }

        // Remove any duplicate (campaign_id, subscriber_id) rows keeping the earliest ID
        $duplicates = DB::table('newsletter_campaign_logs')
            ->select('campaign_id', 'subscriber_id', DB::raw('MIN(id) as keep_id'))
            ->groupBy('campaign_id', 'subscriber_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('newsletter_campaign_logs')
                ->where('campaign_id', $dup->campaign_id)
                ->where('subscriber_id', $dup->subscriber_id)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        if (! Schema::hasIndex('newsletter_campaign_logs', 'newsletter_campaign_logs_campaign_subscriber_unique')) {
            Schema::table('newsletter_campaign_logs', function (Blueprint $table) {
                $table->unique(['campaign_id', 'subscriber_id'], 'newsletter_campaign_logs_campaign_subscriber_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('newsletter_campaign_logs')) {
            return;
        }

        if (Schema::hasIndex('newsletter_campaign_logs', 'newsletter_campaign_logs_campaign_subscriber_unique')) {
            Schema::table('newsletter_campaign_logs', function (Blueprint $table) {
                $table->dropUnique('newsletter_campaign_logs_campaign_subscriber_unique');
            });
        }
    }
};

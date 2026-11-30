<?php

namespace Celios\Core\Jobs\Newsletter;

use Celios\Core\Models\NewsletterCampaign;
use Celios\Core\Models\NewsletterCampaignLog;
use Celios\Core\Models\NewsletterSubscriber;
use Celios\Core\Services\Newsletter\NewsletterMailerService;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class SendNewsletterCampaignJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Keep timeout safely below Laravel's default queue retry_after (90s)
     * so long dispatches cannot trigger duplicate parallel workers.
     */
    public int $timeout = 80;

    public int $uniqueFor = 3600;

    public function __construct(
        public NewsletterCampaign $campaign
    ) {}

    public function uniqueId(): string
    {
        return 'newsletter-campaign-'.$this->campaign->id;
    }

    public function handle(NewsletterMailerService $mailerService): void
    {
        $campaignId = $this->campaign->id;

        // 1. Atomic state transition prevents concurrent duplicate dispatches
        $claimed = NewsletterCampaign::query()
            ->where('id', $campaignId)
            ->whereIn('status', ['draft', 'scheduled'])
            ->update(['status' => 'sending']);

        if ($claimed === 0) {
            return;
        }

        // 2. Query active subscribers based on target locales using chunkById (prevents OOM)
        $query = NewsletterSubscriber::query()->active();

        $targetLocales = $this->campaign->target_locales ?? [];
        if (! empty($targetLocales) && ! in_array('all', $targetLocales, true)) {
            $query->whereIn('locale', $targetLocales);
        }

        $totalCount = (clone $query)->count();

        if ($totalCount === 0) {
            NewsletterCampaign::where('id', $campaignId)->update([
                'status' => 'sent',
                'sent_at' => now(),
                'recipients_count' => 0,
            ]);

            return;
        }

        // Pre-record recipient count while status is already 'sending' (before batch dispatch!)
        NewsletterCampaign::where('id', $campaignId)->update([
            'recipients_count' => $totalCount,
        ]);

        // 3. Stream subscribers in chunks of 500 and dispatch/append to a single Bus batch
        $campaign = $this->campaign;
        $batch = null;
        $index = 0;

        $query->select(['id', 'email', 'locale'])
            ->chunkById(500, function ($subscribers) use ($campaign, $campaignId, $mailerService, &$batch, &$index): void {
                $chunkJobs = [];

                foreach ($subscribers as $subscriber) {
                    $log = NewsletterCampaignLog::firstOrCreate(
                        [
                            'campaign_id' => $campaignId,
                            'subscriber_id' => $subscriber->id,
                        ],
                        [
                            'status' => 'queued',
                        ]
                    );

                    // Skip if already sent on a previous run
                    if ($log->status === 'sent') {
                        continue;
                    }

                    $job = new SendNewsletterEmailJob($campaign, $subscriber->id, $log->id);

                    $delaySeconds = $mailerService->calculateDelaySeconds($index);
                    if ($delaySeconds > 0) {
                        $job->delay(now()->addSeconds($delaySeconds));
                    }

                    $chunkJobs[] = $job;
                    $index++;
                }

                if ($chunkJobs === []) {
                    return;
                }

                if ($batch === null) {
                    $batch = Bus::batch($chunkJobs)
                        ->name("Newsletter Campaign #{$campaign->id}: {$campaign->title}")
                        ->allowFailures()
                        ->then(function () use ($campaignId) {
                            NewsletterCampaign::where('id', $campaignId)->update([
                                'status' => 'sent',
                                'sent_at' => now(),
                            ]);
                        })
                        ->catch(function ($batch, \Throwable $e) use ($campaignId) {
                            Log::error("Error in newsletter campaign batch #{$campaignId}: ".$e->getMessage());
                        })
                        ->finally(function () use ($campaignId) {
                            $campaign = NewsletterCampaign::find($campaignId);
                            if ($campaign && $campaign->status === 'sending') {
                                $campaign->update([
                                    'status' => 'sent',
                                    'sent_at' => now(),
                                ]);
                            }
                        })
                        ->dispatch();
                } else {
                    /** @var Batch $batch */
                    $batch->add($chunkJobs);
                }
            });

        // 4. Record batch_id without clobbering status (batch may have already completed on sync driver)
        if ($batch !== null) {
            NewsletterCampaign::where('id', $campaignId)->update([
                'batch_id' => $batch->id,
                'recipients_count' => $index,
            ]);
        } else {
            NewsletterCampaign::where('id', $campaignId)->update([
                'status' => 'sent',
                'sent_at' => now(),
                'recipients_count' => 0,
            ]);
        }
    }
}

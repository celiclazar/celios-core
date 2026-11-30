<?php

namespace Celios\Core\Jobs\Newsletter;

use Celios\Core\Mail\Newsletter\NewsletterCampaignMail;
use Celios\Core\Models\NewsletterCampaign;
use Celios\Core\Models\NewsletterCampaignLog;
use Celios\Core\Models\NewsletterSubscriber;
use Celios\Core\Services\Newsletter\NewsletterMailerService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendNewsletterEmailJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public NewsletterCampaign $campaign,
        public int $subscriberId,
        public int $logId
    ) {}

    public function handle(NewsletterMailerService $mailerService): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $subscriber = NewsletterSubscriber::find($this->subscriberId);
        $log = NewsletterCampaignLog::find($this->logId);

        if (! $subscriber || ! $log) {
            return;
        }

        // Idempotency guard: never re-send an already delivered email on queue retry
        if ($log->status === 'sent') {
            return;
        }

        if ($subscriber->status !== 'active') {
            $log->update([
                'status' => 'failed',
                'error_message' => 'Subscriber is not active (status: '.$subscriber->status.')',
            ]);

            return;
        }

        try {
            $locale = $subscriber->locale ?: config('locales.default', 'sr');

            // 1. Resolve localized subject and content
            $subject = $this->campaign->getTranslation('subject', $locale);
            if (empty($subject)) {
                $subject = $this->campaign->getTranslation('subject', config('locales.default', 'sr'))
                    ?: $this->campaign->title;
            }

            $content = $this->campaign->getTranslation('content', $locale);
            if (empty($content)) {
                $content = $this->campaign->getTranslation('content', config('locales.default', 'sr')) ?: '';
            }

            // 2. Unsubscribe URLs (human confirmation page + RFC 8058 CSRF-exempt one-click POST)
            $unsubscribeUrl = route('newsletter.unsubscribe.localized', [
                'locale' => $locale,
                'token' => $subscriber->unsubscribe_token,
            ]);
            $rfcUnsubscribeUrl = route('newsletter.unsubscribe.rfc', [
                'token' => $subscriber->unsubscribe_token,
            ]);

            // 3. Tracking URLs
            $trackingPixelUrl = route('newsletter.track.open', [
                'token' => $log->tracking_token,
            ]);

            // 4. Merge tags replacement (HTML-escaped for body, plain text for email subject header)
            $htmlReplacements = [
                '{{first_name}}' => e($subscriber->first_name ?? ''),
                '{{last_name}}' => e($subscriber->last_name ?? ''),
                '{{name}}' => e($subscriber->full_name),
                '{{email}}' => e($subscriber->email),
                '{{unsubscribe_url}}' => $unsubscribeUrl,
            ];
            $plainReplacements = [
                '{{first_name}}' => (string) ($subscriber->first_name ?? ''),
                '{{last_name}}' => (string) ($subscriber->last_name ?? ''),
                '{{name}}' => (string) $subscriber->full_name,
                '{{email}}' => (string) $subscriber->email,
                '{{unsubscribe_url}}' => $unsubscribeUrl,
            ];
            $content = str_replace(array_keys($htmlReplacements), array_values($htmlReplacements), $content);
            $subject = str_replace(array_keys($plainReplacements), array_values($plainReplacements), $subject);

            // 5. Rewrite external links in content for HMAC-signed click tracking (replaces only href attribute)
            $content = (string) preg_replace_callback('/(<a\s+(?:[^>]*?\s+)?href=")([^"]*)(")/i', function ($matches) use ($log) {
                $prefix = $matches[1];
                $url = html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $suffix = $matches[3];

                // Do not rewrite anchors, mailto/tel, or newsletter tracking/unsubscribe links
                if (
                    $url === ''
                    || str_starts_with($url, '#')
                    || preg_match('/^(mailto:|tel:)/i', $url)
                    || str_contains($url, '/newsletter/')
                ) {
                    return $matches[0];
                }

                $sig = hash_hmac('sha256', $log->tracking_token.'|'.$url, (string) config('app.key'));
                $trackingRedirect = route('newsletter.track.click', [
                    'token' => $log->tracking_token,
                    'target' => $url,
                    'sig' => $sig,
                ]);

                return $prefix.e($trackingRedirect).$suffix;
            }, $content);

            // 6. Send email
            $mailer = $mailerService->getMailer();
            $fromEmail = $mailerService->getFromAddress();
            $fromName = $mailerService->getFromName();

            $mail = new NewsletterCampaignMail(
                $this->campaign,
                $subscriber,
                $subject,
                $content,
                $unsubscribeUrl,
                $trackingPixelUrl,
                $fromEmail,
                $fromName,
                $rfcUnsubscribeUrl
            );

            $mailer->to($subscriber->email)->send($mail);

            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $this->campaign->increment('sent_count');
        } catch (\Throwable $e) {
            Log::error("Failed sending newsletter campaign #{$this->campaign->id} to {$subscriber->email}: ".$e->getMessage());

            $log->update([
                'status' => 'failed',
                'error_message' => substr($e->getMessage(), 0, 1000),
            ]);

            throw $e;
        }
    }
}

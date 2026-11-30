<?php

namespace Celios\Core\Http\Controllers;

use Celios\Core\Jobs\Newsletter\SendSubscriptionConfirmationJob;
use Celios\Core\Models\NewsletterCampaign;
use Celios\Core\Models\NewsletterCampaignLog;
use Celios\Core\Models\NewsletterSubscriber;
use Celios\Core\Services\Security\CaptchaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    /**
     * Handle public subscription request.
     */
    public function subscribe(Request $request, ?string $locale = null): JsonResponse|RedirectResponse
    {
        $supportedLocales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));
        $currentLocale = ($locale && in_array($locale, $supportedLocales, true))
            ? $locale
            : app()->getLocale();

        App::setLocale($currentLocale);

        // 1. Spam Honeypot verification (matching FormSubmissionController)
        if ($request->filled('_hp_name')) {
            return $this->subscribeResponse($request, true, __('newsletter.subscribed_success'));
        }

        if ($request->filled('_hp_time')) {
            $renderTime = (int) $request->input('_hp_time');
            if (time() - $renderTime < 2) {
                return $this->subscribeResponse($request, true, __('newsletter.subscribed_success'));
            }
        }

        // 1b. Captcha verification when enabled
        $captchaService = app(CaptchaService::class);
        if ($captchaService->isEnabled()) {
            $captchaToken = $request->input('cf-turnstile-response')
                ?: $request->input('g-recaptcha-response')
                ?: $request->input('_captcha_token');

            if (! $captchaService->verify(is_string($captchaToken) ? $captchaToken : null, $request->ip())) {
                $captchaError = __('forms.captcha_failed', [], 'Spam verification failed. Please try again.');
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $captchaError,
                        'errors' => ['captcha' => [$captchaError]],
                    ], 422);
                }

                return redirect()->back()->withErrors(['captcha' => $captchaError])->withInput();
            }
        }

        // 2. Validate input
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'first_name' => 'nullable|string|max:100',
            'last_name' => 'nullable|string|max:100',
        ]);

        $email = strtolower(trim($validated['email']));
        $doubleOptIn = (bool) setting('newsletter_double_opt_in', true);

        // 3. Find or initialize subscriber
        $subscriber = NewsletterSubscriber::where('email', $email)->first();

        if ($subscriber) {
            if ($subscriber->status === 'active') {
                return $this->subscribeResponse($request, true, __('newsletter.already_subscribed'));
            }

            // Never reactivate hard-bounced email addresses automatically (protects sender reputation)
            if ($subscriber->status === 'bounced') {
                return $this->subscribeResponse($request, true, __('newsletter.confirm_email_sent'));
            }

            // If pending or unsubscribed, re-issue confirmation or reactivate
            $subscriber->update([
                'first_name' => $validated['first_name'] ?? $subscriber->first_name,
                'last_name' => $validated['last_name'] ?? $subscriber->last_name,
                'locale' => $currentLocale,
                'ip_address' => $request->ip(),
                'status' => $doubleOptIn ? 'pending' : 'active',
                'verification_token' => $doubleOptIn ? Str::random(40) : null,
                'verified_at' => $doubleOptIn ? null : now(),
            ]);
        } else {
            $subscriber = NewsletterSubscriber::create([
                'email' => $email,
                'first_name' => $validated['first_name'] ?? null,
                'last_name' => $validated['last_name'] ?? null,
                'locale' => $currentLocale,
                'status' => $doubleOptIn ? 'pending' : 'active',
                'verification_token' => $doubleOptIn ? Str::random(40) : null,
                'verified_at' => $doubleOptIn ? null : now(),
                'unsubscribe_token' => Str::random(40),
                'ip_address' => $request->ip(),
                'signup_source' => $request->input('source', 'website'),
            ]);
        }

        // 4. Dispatch verification job if double opt-in is active
        if ($doubleOptIn && $subscriber->status === 'pending') {
            SendSubscriptionConfirmationJob::dispatch($subscriber);

            return $this->subscribeResponse($request, true, __('newsletter.confirm_email_sent'));
        }

        return $this->subscribeResponse($request, true, __('newsletter.subscribed_success'));
    }

    /**
     * Double Opt-In verification page.
     */
    public function verify(Request $request, ?string $locale = null, ?string $token = null): View|RedirectResponse
    {
        if ($token === null && $locale !== null) {
            $token = $locale;
            $locale = null;
        }

        $supportedLocales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));

        if ($locale && in_array($locale, $supportedLocales, true)) {
            App::setLocale($locale);
        }

        $subscriber = NewsletterSubscriber::where('verification_token', $token)->first();

        if (! $subscriber) {
            return view('newsletter.verified', [
                'status' => 'already_or_invalid',
                'message' => __('newsletter.verify_invalid_or_expired'),
            ]);
        }

        $subscriber->markVerified();

        return view('newsletter.verified', [
            'status' => 'success',
            'subscriber' => $subscriber,
            'message' => __('newsletter.verify_success_message'),
        ]);
    }

    /**
     * Unsubscribe web page.
     * GET renders a confirmation button so automated email security scanners do not
     * accidentally unsubscribe users; POST confirms and performs the unsubscribe.
     */
    public function unsubscribe(Request $request, ?string $locale = null, ?string $token = null): View|RedirectResponse
    {
        if ($token === null && $locale !== null) {
            $token = $locale;
            $locale = null;
        }

        $supportedLocales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));

        if ($locale && in_array($locale, $supportedLocales, true)) {
            App::setLocale($locale);
        }

        $subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();

        if (! $subscriber) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            $subscriber->markUnsubscribed();

            return view('newsletter.unsubscribed', [
                'subscriber' => $subscriber,
                'confirmed' => true,
                'message' => __('newsletter.unsubscribed_success'),
            ]);
        }

        $alreadyUnsubscribed = $subscriber->status === 'unsubscribed';
        $actionUrl = $locale
            ? route('newsletter.unsubscribe.localized', ['locale' => $locale, 'token' => $token])
            : route('newsletter.unsubscribe', ['token' => $token]);

        return view('newsletter.unsubscribed', [
            'subscriber' => $subscriber,
            'confirmed' => $alreadyUnsubscribed,
            'actionUrl' => $actionUrl,
            'message' => __('newsletter.unsubscribed_success'),
        ]);
    }

    /**
     * RFC 8058 One-Click Unsubscribe POST endpoint.
     */
    public function unsubscribeRfc(string $token): Response
    {
        $subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();

        if ($subscriber) {
            $subscriber->markUnsubscribed();
        }

        return response('Unsubscribed successfully', 200, [
            'Content-Type' => 'text/plain',
        ]);
    }

    /**
     * Track email opens via 1x1 transparent GIF pixel.
     */
    public function trackOpen(string $token): Response
    {
        $log = NewsletterCampaignLog::where('tracking_token', $token)->first();

        if ($log) {
            $updated = NewsletterCampaignLog::whereKey($log->id)
                ->whereNull('opened_at')
                ->update(['opened_at' => now()]);

            if ($updated === 1) {
                NewsletterCampaign::where('id', $log->campaign_id)->increment('open_count');
            }
        }

        // 1x1 transparent GIF
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        return response($gif, 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Track link clicks and redirect safely.
     * Supports HMAC-signed external campaign URLs as well as configured host allowlists.
     */
    public function trackClick(Request $request, string $token): RedirectResponse
    {
        $target = $request->query('target');
        $sig = $request->query('sig');

        $log = NewsletterCampaignLog::where('tracking_token', $token)->first();

        if ($log) {
            $clickUpdated = NewsletterCampaignLog::whereKey($log->id)
                ->whereNull('clicked_at')
                ->update(['clicked_at' => now()]);
            if ($clickUpdated === 1) {
                NewsletterCampaign::where('id', $log->campaign_id)->increment('click_count');
            }

            $openUpdated = NewsletterCampaignLog::whereKey($log->id)
                ->whereNull('opened_at')
                ->update(['opened_at' => now()]);
            if ($openUpdated === 1) {
                NewsletterCampaign::where('id', $log->campaign_id)->increment('open_count');
            }
        }

        if (empty($target) || ! is_string($target) || ! filter_var($target, FILTER_VALIDATE_URL)) {
            return redirect()->to('/');
        }

        // Restrict scheme to http/https only
        $scheme = strtolower((string) parse_url($target, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return redirect()->to('/');
        }

        // Allow any http/https link explicitly HMAC-signed by our campaign mailer for this tracking token
        $expectedSig = hash_hmac('sha256', $token.'|'.$target, (string) config('app.key'));
        if (is_string($sig) && $sig !== '' && hash_equals($expectedSig, $sig)) {
            return redirect()->away($target);
        }

        // Unsigned click links fall back to strict host allowlist
        $targetHost = strtolower((string) parse_url($target, PHP_URL_HOST));
        $appHost = strtolower((string) parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST));
        $devHosts = app()->environment(['local', 'testing']) ? ['localhost', '127.0.0.1'] : [];

        $allowedHosts = array_filter(array_map(
            static fn ($h): string => strtolower(trim((string) $h)),
            array_merge([$appHost], $devHosts, (array) config('newsletter.allowed_redirect_hosts', []))
        ));

        if ($targetHost === '' || ! in_array($targetHost, $allowedHosts, true)) {
            return redirect()->to('/');
        }

        return redirect()->away($target);
    }

    private function subscribeResponse(Request $request, bool $success, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('newsletter_status', [
            'success' => $success,
            'message' => $message,
        ]);
    }
}

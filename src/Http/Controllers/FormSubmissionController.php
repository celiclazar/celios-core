<?php

namespace Celios\Core\Http\Controllers;

use Celios\Core\Models\Form;
use Celios\Core\Models\FormSubmission;
use Celios\Core\Services\Forms\FormSubmissionService;
use Celios\Core\Services\Security\CaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class FormSubmissionController extends Controller
{
    public function __construct(
        protected FormSubmissionService $submissionService
    ) {}

    public function submit(Request $request, ?string $locale = null, ?string $slug = null): JsonResponse|RedirectResponse
    {
        // 1. Resolve Locale and Slug
        $targetSlug = $slug ?: $locale;
        $supportedLocales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));

        if ($locale && in_array($locale, $supportedLocales, true)) {
            App::setLocale($locale);
        }

        // 2. Find Active Form (avoid passing non-numeric slugs into integer `id` column on PostgreSQL)
        $form = Form::where('is_active', true)
            ->where(function ($query) use ($targetSlug) {
                $query->where('slug', $targetSlug);
                if (is_string($targetSlug) && ctype_digit($targetSlug)) {
                    $query->orWhere('id', (int) $targetSlug);
                }
            })
            ->first();

        if (! $form) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('forms.submission_failed'),
                ], 404);
            }
            abort(404);
        }

        // 3. Spam Honeypot Verification
        if ($request->filled('_hp_name')) {
            return $this->successResponse($request, $form, __('forms.submission_successful'));
        }

        if ($request->filled('_hp_time')) {
            $renderTime = (int) $request->input('_hp_time');
            if (time() - $renderTime < 2) {
                return $this->successResponse($request, $form, __('forms.submission_successful'));
            }
        }

        // 3.1 Bot & Spam Captcha Verification (Turnstile / reCAPTCHA)
        $captchaService = app(CaptchaService::class);
        if ($captchaService->isEnabled()) {
            $token = $request->input('cf-turnstile-response')
                ?: $request->input('g-recaptcha-response')
                ?: $request->input('_captcha_token');

            if (! $captchaService->verify($token, $request->ip())) {
                $captchaError = __('forms.captcha_failed', [], 'Spam verification failed. Please try again.');

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $captchaError,
                        'errors' => ['captcha' => [$captchaError]],
                    ], 422);
                }

                return redirect()->back()
                    ->withErrors(['captcha' => $captchaError])
                    ->withInput();
            }
        }

        // 4. Validate Dynamic Fields
        $currentLocale = app()->getLocale();
        $validator = $this->submissionService->makeValidator($form, $request, $currentLocale);

        if ($validator->fails()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('forms.submission_failed'),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        // 5. Quarantine Files, Store Submission & Dispatch Notifications
        $result = $this->submissionService->storeSubmission($form, $request, 'web');

        if ($result['malware_field'] !== null) {
            $malwareError = __('forms.malware_detected', [], 'The uploaded file failed security scanning (malware detected).');
            $key = $result['malware_field'];

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $malwareError,
                    'errors' => [$key => [$malwareError]],
                ], 422);
            }

            return redirect()->back()
                ->withErrors([$key => $malwareError])
                ->withInput();
        }

        // 6. Return Response
        $successMessage = $form->getTranslation('success_message', $currentLocale, true) ?: __('forms.submission_successful');

        return $this->successResponse($request, $form, $successMessage);
    }

    protected function successResponse(Request $request, Form $form, string $message): JsonResponse|RedirectResponse
    {
        $redirectUrl = $form->getResolvedRedirectUrl(app()->getLocale());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => $redirectUrl,
            ]);
        }

        if ($redirectUrl) {
            return redirect()->away($redirectUrl)->with('success', $message);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Securely stream uploaded submission attachment to authorized staff/admin.
     */
    public function adminDownload(Request $request, int $id, string $key)
    {
        $user = auth()->user();
        $submission = FormSubmission::with('form')->findOrFail($id);

        if (! $user || ! Gate::forUser($user)->allows('view', $submission)) {
            abort(403, 'Unauthorized access to submission attachment.');
        }

        $files = $submission->files ?? [];

        if (! isset($files[$key])) {
            abort(404, 'File not found in submission.');
        }

        $fileData = $files[$key];
        $filePath = is_array($fileData) ? ($fileData['path'] ?? null) : $fileData;
        $originalName = is_array($fileData) ? ($fileData['original_name'] ?? basename((string) $filePath)) : basename((string) $filePath);
        $safeFilename = sanitize_header_filename($originalName);

        if (! $filePath) {
            abort(404, 'File path is missing.');
        }

        $diskName = is_array($fileData) && isset($fileData['disk']) ? $fileData['disk'] : 'submissions';
        $disk = Storage::disk($diskName);

        // Fallback for legacy submissions stored on public disk
        if (! $disk->exists($filePath) && Storage::disk('public')->exists($filePath)) {
            $disk = Storage::disk('public');
        }

        if (! $disk->exists($filePath)) {
            abort(404, 'File does not exist on storage disk.');
        }

        return $disk->download($filePath, $safeFilename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

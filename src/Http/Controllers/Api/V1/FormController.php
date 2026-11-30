<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\FormResource;
use Celios\Core\Http\Resources\V1\FormSubmissionResource;
use Celios\Core\Models\Form;
use Celios\Core\Models\FormSubmission;
use Celios\Core\Services\Forms\FormSubmissionService;
use Celios\Core\Services\Security\CaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class FormController extends Controller
{
    public function __construct(
        protected FormSubmissionService $submissionService
    ) {}

    /**
     * Get active form schema and field definitions by slug or ID.
     */
    public function show(string $slug): FormResource
    {
        $form = Form::where('is_active', true)
            ->where(function ($query) use ($slug) {
                $query->where('slug', $slug)
                    ->orWhere('id', is_numeric($slug) ? (int) $slug : 0);
            })
            ->firstOrFail();

        return new FormResource($form);
    }

    /**
     * Submit an active form by slug or ID.
     */
    public function submit(Request $request, string $slug): JsonResponse
    {
        $currentLocale = app()->getLocale();

        // 1. Find Active Form
        $form = Form::where('is_active', true)
            ->where(function ($query) use ($slug) {
                $query->where('slug', $slug)
                    ->orWhere('id', is_numeric($slug) ? (int) $slug : 0);
            })
            ->first();

        if (! $form) {
            return response()->json([
                'success' => false,
                'message' => 'Form not found or inactive.',
            ], 404);
        }

        // 2. Spam Honeypot verification
        if ($request->filled('_hp_name')) {
            return response()->json([
                'success' => true,
                'message' => $form->getTranslation('success_message', $currentLocale, false) ?: 'Thank you for your submission.',
            ]);
        }

        // 2.1 Bot & Spam Captcha Verification (Turnstile / reCAPTCHA)
        $captchaService = app(CaptchaService::class);
        if ($captchaService->isEnabled()) {
            $token = $request->input('cf-turnstile-response')
                ?: $request->input('g-recaptcha-response')
                ?: $request->input('_captcha_token');

            if (! $captchaService->verify($token, $request->ip())) {
                return response()->json([
                    'success' => false,
                    'message' => 'Spam verification failed. Please try again.',
                    'errors' => ['captcha' => ['Spam verification failed. Please try again.']],
                ], 422);
            }
        }

        // 3. Validate Dynamic Fields
        $validator = $this->submissionService->makeValidator($form, $request, $currentLocale);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // 4. Quarantine Files, Store Submission & Dispatch Notifications
        $result = $this->submissionService->storeSubmission($form, $request, 'API');

        if ($result['malware_field'] !== null) {
            return response()->json([
                'success' => false,
                'message' => 'The uploaded file failed security scanning (malware detected).',
                'errors' => [$result['malware_field'] => ['The uploaded file failed security scanning (malware detected).']],
            ], 422);
        }

        $confirmationMessage = $form->getTranslation('success_message', $currentLocale, false) ?: 'Thank you for your submission.';

        return response()->json([
            'success' => true,
            'message' => $confirmationMessage,
            'submission_id' => $result['submission']->id,
        ], 201);
    }

    /**
     * List all forms with submission counts (Admin).
     */
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Form::class);

        $forms = Form::query()
            ->withCount('submissions')
            ->latest('id')
            ->get();

        return FormResource::collection($forms);
    }

    /**
     * Show any form including inactive (Admin).
     */
    public function adminShow(Form $form): FormResource
    {
        $this->authorize('view', $form);

        return new FormResource($form->loadCount('submissions'));
    }

    /**
     * Create a new dynamic form (Admin).
     */
    public function store(Request $request): FormResource
    {
        $this->authorize('create', Form::class);

        $validated = $request->validate([
            'title' => ['required', 'array'],
            'slug' => ['required', 'string', 'max:255', 'unique:forms,slug'],
            'description' => ['nullable', 'array'],
            'fields' => ['required', 'array'],
            'recipient_emails' => ['nullable', 'array'],
            'send_confirmation_email' => ['boolean'],
            'confirmation_email_subject' => ['nullable', 'array'],
            'confirmation_email_body' => ['nullable', 'array'],
            'success_message' => ['nullable', 'array'],
            'submit_button_text' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $form = Form::create($validated);

        return new FormResource($form);
    }

    /**
     * Update an existing dynamic form (Admin).
     */
    public function update(Request $request, Form $form): FormResource
    {
        $this->authorize('update', $form);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'array'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('forms', 'slug')->ignore($form->id)],
            'description' => ['nullable', 'array'],
            'fields' => ['sometimes', 'required', 'array'],
            'recipient_emails' => ['nullable', 'array'],
            'send_confirmation_email' => ['boolean'],
            'confirmation_email_subject' => ['nullable', 'array'],
            'confirmation_email_body' => ['nullable', 'array'],
            'success_message' => ['nullable', 'array'],
            'submit_button_text' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $form->update($validated);

        return new FormResource($form);
    }

    /**
     * Delete a dynamic form (Admin).
     */
    public function destroy(Form $form): JsonResponse
    {
        $this->authorize('delete', $form);

        $form->delete();

        return response()->json([
            'message' => 'Form deleted successfully.',
        ]);
    }

    /**
     * List paginated submissions for a form (Admin).
     */
    public function submissions(Request $request, Form $form): AnonymousResourceCollection
    {
        $this->authorize('viewAny', FormSubmission::class);
        abort_unless($form->canUserViewSubmissions($request->user()), 403);

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        $submissions = $form->submissions()
            ->paginate($perPage)
            ->withQueryString();

        return FormSubmissionResource::collection($submissions);
    }

    /**
     * Mark a form submission as read/unread (Admin).
     */
    public function markSubmissionRead(Request $request, Form $form, FormSubmission $submission): FormSubmissionResource
    {
        abort_unless($submission->form_id === $form->id, 404);
        $this->authorize('update', $submission);

        $submission->update([
            'is_read' => $request->boolean('is_read', true),
        ]);

        return new FormSubmissionResource($submission);
    }

    /**
     * Delete a form submission (Admin).
     */
    public function destroySubmission(Form $form, FormSubmission $submission): JsonResponse
    {
        abort_unless($submission->form_id === $form->id, 404);
        $this->authorize('delete', $submission);

        $submission->delete();

        return response()->json([
            'message' => 'Submission deleted successfully.',
        ]);
    }
}

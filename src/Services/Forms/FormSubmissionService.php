<?php

namespace Celios\Core\Services\Forms;

use Celios\Core\Exceptions\MalwareDetectedException;
use Celios\Core\Models\Form;
use Celios\Core\Models\FormSubmission;
use Celios\Core\Models\User;
use Celios\Core\Notifications\FormSubmissionConfirmationNotification;
use Celios\Core\Notifications\NewFormSubmissionNotification;
use Celios\Core\Services\Security\FileScannerInterface;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator as ValidationValidator;

class FormSubmissionService
{
    /**
     * @var array<int, string>
     */
    protected const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'phar', 'exe', 'bat', 'sh', 'svg', 'html', 'htm', 'js', 'cmd', 'cgi', 'pl', 'py',
    ];

    /**
     * @var array<int, string>
     */
    protected const EXCLUDED_KEYS = [
        '_token', '_hp_name', '_hp_time', '_method', 'cf-turnstile-response', 'g-recaptcha-response', '_captcha_token',
    ];

    /**
     * Build a Laravel validator for the dynamic form definition.
     */
    public function makeValidator(Form $form, Request $request, string $locale): ValidationValidator
    {
        $fields = $form->fields ?? [];
        $rules = [];
        $customAttributes = [];

        foreach ($fields as $field) {
            $key = $field['key'] ?? null;
            if (! $key) {
                continue;
            }

            $type = $field['type'] ?? 'text';
            $isRequired = ! empty($field['required']);
            $fieldRules = [$isRequired ? 'required' : 'nullable'];

            $label = $key;
            if (isset($field['label'])) {
                $label = is_array($field['label'])
                    ? ($field['label'][$locale] ?? $field['label']['sr'] ?? $field['label']['en'] ?? $key)
                    : (string) $field['label'];
            }
            $customAttributes[$key] = $label;

            switch ($type) {
                case 'email':
                    $fieldRules[] = 'email';
                    break;
                case 'tel':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:50';
                    break;
                case 'number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'date':
                    $fieldRules[] = 'date';
                    break;
                case 'checkbox':
                    $fieldRules[] = is_array($request->input($key)) ? 'array' : 'nullable';
                    break;
                case 'file':
                    $fieldRules[] = 'file';
                    $fieldRules[] = 'max:20480';
                    if (! empty($field['allowed_types'])) {
                        $extensions = array_filter(array_map('trim', explode(',', str_replace('.', '', $field['allowed_types']))));
                        if (! empty($extensions)) {
                            $fieldRules[] = 'mimes:'.implode(',', $extensions);
                        }
                    } else {
                        $fieldRules[] = 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,jpg,jpeg,png,webp,zip';
                    }
                    $fieldRules[] = function ($attribute, $value, $fail): void {
                        if ($value instanceof UploadedFile) {
                            $ext = strtolower($value->getClientOriginalExtension());
                            if (in_array($ext, self::DANGEROUS_EXTENSIONS, true)) {
                                $fail("Files with extension [{$ext}] are forbidden for security reasons.");
                            }
                        }
                    };
                    break;
                case 'textarea':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:10000';
                    break;
                case 'text':
                case 'select':
                case 'radio':
                default:
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:500';
                    break;
            }

            $rules[$key] = $fieldRules;
        }

        return Validator::make($request->all(), $rules, [], $customAttributes);
    }

    /**
     * Scan & quarantine uploaded files, whitelist defined fields, store submission, and dispatch notifications.
     *
     * @return array{submission: FormSubmission|null, malware_field: string|null}
     */
    public function storeSubmission(Form $form, Request $request, string $channel = 'web'): array
    {
        $fields = $form->fields ?? [];
        $uploadedFiles = [];
        $data = [];
        $scanner = app(FileScannerInterface::class);

        foreach ($fields as $field) {
            $key = $field['key'] ?? null;
            if (! $key || in_array($key, self::EXCLUDED_KEYS, true)) {
                continue;
            }

            $type = $field['type'] ?? 'text';

            if ($type === 'file') {
                if ($request->hasFile($key)) {
                    $file = $request->file($key);
                    if ($file && $file->isValid()) {
                        try {
                            $scanner->scan($file);
                        } catch (MalwareDetectedException $e) {
                            $this->cleanupUploadedFiles($uploadedFiles);

                            Log::alert('[SECURITY_AUDIT] Malware blocked in form submission', [
                                'channel' => $channel,
                                'field' => $key,
                                'filename' => $file->getClientOriginalName(),
                                'virus' => $e->getVirusName() ?: $e->getMessage(),
                                'ip' => $request->ip(),
                            ]);

                            return ['submission' => null, 'malware_field' => $key];
                        } catch (\Throwable $e) {
                            $this->cleanupUploadedFiles($uploadedFiles);
                            throw $e;
                        }

                        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                        $storedName = Str::uuid().'.'.$ext;
                        $path = $file->storeAs('submissions/'.date('Y/m'), $storedName, 'submissions');
                        $uploadedFiles[$key] = [
                            'field' => $key,
                            'path' => $path,
                            'original_name' => $file->getClientOriginalName(),
                            'disk' => 'submissions',
                            'size' => $file->getSize(),
                            'mime_type' => $file->getMimeType(),
                        ];
                        $data[$key] = $file->getClientOriginalName();
                    }
                }
            } elseif ($request->has($key) || $channel === 'web') {
                $data[$key] = $request->input($key);
            }
        }

        $submission = $form->submissions()->create([
            'data' => $data,
            'files' => $uploadedFiles,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'is_read' => false,
        ]);

        $this->sendNotifications($form, $submission, $data);

        return ['submission' => $submission, 'malware_field' => null];
    }

    /**
     * Best-effort cleanup of already uploaded submission files if a subsequent file fails scanning/validation.
     *
     * @param  array<string, array<string, mixed>>  $uploadedFiles
     */
    protected function cleanupUploadedFiles(array $uploadedFiles): void
    {
        foreach ($uploadedFiles as $fileData) {
            $path = $fileData['path'] ?? null;
            $disk = is_string($fileData['disk'] ?? null) ? $fileData['disk'] : 'submissions';
            if (is_string($path) && $path !== '') {
                try {
                    Storage::disk($disk)->delete($path);
                } catch (\Throwable) {
                    // Ignore cleanup failure
                }
            }
        }
    }

    /**
     * Dispatch email & database notifications consistently for both web and API submissions.
     *
     * @param  array<string, mixed>  $data
     */
    public function sendNotifications(Form $form, FormSubmission $submission, array $data = []): void
    {
        $adminNotification = new NewFormSubmissionNotification($submission);

        // A. Email notifications to assigned users and explicit recipient_emails
        try {
            $recipientUserIds = $form->recipient_user_ids ?? [];
            if (is_array($recipientUserIds) && ! empty($recipientUserIds)) {
                $users = User::query()
                    ->whereIn('id', $recipientUserIds)
                    ->where('status', 'active')
                    ->get();
                foreach ($users as $u) {
                    if ($u->email) {
                        Notification::route('mail', trim($u->email))->notify($adminNotification);
                    }
                }
            }

            $legacyEmails = $form->recipient_emails ?? [];
            if (is_array($legacyEmails)) {
                foreach ($legacyEmails as $email) {
                    if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        Notification::route('mail', trim($email))->notify($adminNotification);
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // B. In-app database notifications scoped to active authorized staff/admins
        try {
            $authorizedRoles = is_array($form->authorized_roles) && ! empty($form->authorized_roles)
                ? array_values(array_unique(array_merge(['super_admin', 'super-admin'], $form->authorized_roles)))
                : ['super_admin', 'super-admin', 'admin', 'panel_user'];

            $usersToNotify = User::query()
                ->where('status', 'active')
                ->where(function ($query) use ($authorizedRoles, $form) {
                    $query->whereHas('roles', fn ($roleQuery) => $roleQuery->whereIn('name', $authorizedRoles));

                    if (is_array($form->recipient_user_ids) && ! empty($form->recipient_user_ids)) {
                        $query->orWhereIn('id', $form->recipient_user_ids);
                    }
                })
                ->with('roles')
                ->get()
                ->filter(fn (User $user) => $form->canUserViewSubmissions($user));

            if ($usersToNotify->isNotEmpty()) {
                Notification::send($usersToNotify, $adminNotification);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // C. Auto-responder confirmation email to submitter (explicit email-typed field only)
        if ($form->send_confirmation_email) {
            try {
                $submitterEmail = null;
                foreach ($form->fields ?? [] as $f) {
                    if (($f['type'] ?? '') === 'email' && ! empty($data[$f['key']])) {
                        $submitterEmail = $data[$f['key']];
                        break;
                    }
                }

                if (is_string($submitterEmail) && filter_var($submitterEmail, FILTER_VALIDATE_EMAIL)) {
                    Notification::route('mail', trim($submitterEmail))
                        ->notify(new FormSubmissionConfirmationNotification($submission));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}

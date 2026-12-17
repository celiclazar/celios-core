<?php

namespace Celios\Core\Models;

use Celios\Core\Traits\HasLocalizedDisplay;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User;
use Spatie\Translatable\HasTranslations;

class Form extends Model
{
    use HasFactory, HasLocalizedDisplay, HasTranslations, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'fields',
        'recipient_emails',
        'recipient_user_ids',
        'send_confirmation_email',
        'confirmation_email_subject',
        'confirmation_email_body',
        'redirect_type',
        'redirect_page_id',
        'redirect_url',
        'success_message',
        'submit_button_text',
        'authorized_roles',
        'is_active',
    ];

    public $translatable = [
        'title',
        'description',
        'success_message',
        'submit_button_text',
        'confirmation_email_subject',
        'confirmation_email_body',
    ];

    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'fields' => 'array',
        'recipient_emails' => 'array',
        'recipient_user_ids' => 'array',
        'send_confirmation_email' => 'boolean',
        'confirmation_email_subject' => 'array',
        'confirmation_email_body' => 'array',
        'success_message' => 'array',
        'submit_button_text' => 'array',
        'authorized_roles' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class)->latest('id');
    }

    protected static function booted(): void
    {
        static::saving(function (Form $form) {
            if (filled($form->slug)) {
                $normalizedSlug = (string) str((string) $form->slug)->slug('-');
                if ($normalizedSlug !== '') {
                    $form->slug = $normalizedSlug;
                }
            }

            $fields = $form->fields ?? [];
            if (is_array($fields)) {
                $usedKeys = [];
                $updatedFields = [];
                foreach ($fields as $field) {
                    if (! is_array($field)) {
                        continue;
                    }

                    $rawKey = $field['key'] ?? null;
                    if (blank($rawKey)) {
                        $label = is_array($field['label'] ?? null)
                            ? ($field['label']['sr'] ?? $field['label']['en'] ?? $field['label']['it'] ?? reset($field['label']) ?: 'field')
                            : ($field['label'] ?? 'field');

                        $slug = (string) str((string) $label)->slug('_');
                        $key = filled($slug) ? $slug : 'field';
                    } else {
                        $sanitized = (string) str((string) $rawKey)->slug('_');
                        $key = filled($sanitized) ? $sanitized : 'field';
                    }

                    $originalKey = $key;
                    $counter = 1;
                    while (in_array($key, $usedKeys, true)) {
                        $key = "{$originalKey}_{$counter}";
                        $counter++;
                    }
                    $usedKeys[] = $key;
                    $field['key'] = $key;
                    $updatedFields[] = $field;
                }
                $form->fields = $updatedFields;
            }
        });

        static::forceDeleting(function (Form $form) {
            $form->submissions()->select(['id', 'files'])->chunkById(100, function ($submissions): void {
                foreach ($submissions as $submission) {
                    $submission->deleteStoredFiles();
                }
            });
        });
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function redirectPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'redirect_page_id');
    }

    public function getResolvedRedirectUrl(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();

        if ($this->redirect_type === 'page' && $this->redirect_page_id) {
            $page = $this->redirectPage ?? Page::find($this->redirect_page_id);

            return $page ? $page->getUrl($locale) : null;
        }

        if ($this->redirect_type === 'custom' && filled($this->redirect_url)) {
            $url = trim($this->redirect_url);
            if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
                return $url;
            }

            return url('/'.ltrim($url, '/'));
        }

        return null;
    }

    /**
     * Check if a given user has permission to view submissions of this form.
     */
    public function canUserViewSubmissions(?User $user = null): bool
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'super-admin'])) {
            return true;
        }

        $roles = $this->authorized_roles ?? [];

        if (empty($roles)) {
            return true;
        }

        return method_exists($user, 'hasAnyRole') && $user->hasAnyRole($roles);
    }
}

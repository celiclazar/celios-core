<?php

namespace Celios\Core\Services;

use Celios\Core\Enums\PageType;
use Celios\Core\Models\CmsSlug;
use Celios\Core\Models\Form;
use Celios\Core\Models\Page;
use Celios\Core\Models\Post;
use Celios\Core\Models\Section;

class ContentDuplicator
{
    public function duplicatePage(Page $page): Page
    {
        $parentId = $page->isSystem() ? null : $page->parent_id;
        $titles = $this->appendTitleSuffix($page->getTranslations('title') ?: []);
        $slugs = $this->generateUniquePageSlugs($page, $parentId);

        return Page::create([
            'parent_id' => $parentId,
            'title' => $titles,
            'slug' => $slugs,
            'type' => PageType::STANDARD,
            'content' => $page->content,
            'draft_content' => $page->draft_content,
            'seo' => $page->seo,
            'is_visible' => false,
            'published_at' => null,
            'unpublished_at' => null,
        ]);
    }

    public function duplicatePost(Post $post, ?int $authorId = null): Post
    {
        $titles = $this->appendTitleSuffix($post->getTranslations('title') ?: []);
        $slugs = $this->generateUniqueLocalizedSlugs(Post::class, $post->getTranslations('slug') ?: []);

        return Post::create([
            'category_id' => $post->category_id,
            'author_id' => $authorId ?? $post->author_id,
            'featured_image_id' => $post->featured_image_id,
            'title' => $titles,
            'slug' => $slugs,
            'excerpt' => $post->getTranslations('excerpt') ?: [],
            'body' => $post->getTranslations('body') ?: [],
            'seo' => $post->seo,
            'is_published' => false,
            'published_at' => null,
            'views_count' => 0,
        ]);
    }

    public function duplicateSection(Section $section): Section
    {
        $newSlug = null;
        if (filled($section->slug)) {
            $base = trim((string) $section->slug).'-copy';
            $candidate = $base;
            $counter = 2;
            while (Section::withTrashed()->where('slug', $candidate)->exists()) {
                $candidate = "{$base}-{$counter}";
                $counter++;
            }
            $newSlug = $candidate;
        }

        return Section::create([
            'name' => trim((string) $section->name).' (Copy)',
            'slug' => $newSlug,
            'category' => $section->category,
            'layout' => $section->layout ?? '1_col',
            'style' => $section->style,
            'header' => $section->header,
            'columns' => $section->columns,
            'is_active' => false,
        ]);
    }

    public function duplicateForm(Form $form): Form
    {
        $titles = $this->appendTitleSuffix($form->getTranslations('title') ?: []);
        $baseSlug = filled($form->slug) ? trim((string) $form->slug).'-copy' : 'form-copy';
        $candidate = $baseSlug;
        $counter = 2;
        while (Form::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return Form::create([
            'title' => $titles,
            'slug' => $candidate,
            'description' => $form->getTranslations('description') ?: [],
            'fields' => $form->fields,
            'recipient_emails' => $form->recipient_emails,
            'recipient_user_ids' => $form->recipient_user_ids,
            'send_confirmation_email' => (bool) $form->send_confirmation_email,
            'confirmation_email_subject' => $form->getTranslations('confirmation_email_subject') ?: [],
            'confirmation_email_body' => $form->getTranslations('confirmation_email_body') ?: [],
            'redirect_type' => $form->redirect_type ?? 'none',
            'redirect_page_id' => $form->redirect_page_id,
            'redirect_url' => $form->redirect_url,
            'success_message' => $form->getTranslations('success_message') ?: [],
            'submit_button_text' => $form->getTranslations('submit_button_text') ?: [],
            'authorized_roles' => $form->authorized_roles,
            'is_active' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $translations
     * @return array<string, string>
     */
    protected function appendTitleSuffix(array $translations): array
    {
        $result = [];
        foreach ($translations as $locale => $value) {
            if (is_string($value) && trim($value) !== '') {
                $result[(string) $locale] = trim($value).' (Copy)';
            }
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    protected function generateUniquePageSlugs(Page $page, ?int $parentId): array
    {
        $parent = $parentId !== null ? Page::query()->find($parentId) : null;
        $result = [];

        foreach ($page->getTranslations('slug') ?: [] as $locale => $slug) {
            if (! is_string($slug) || trim($slug) === '') {
                continue;
            }

            $cleanLeaf = ltrim(trim($slug), '/');
            $parentPrefix = '';
            if ($parent && ! $parent->isSystem()) {
                $parentSlug = trim($parent->getNestedSlug((string) $locale), '/');
                if ($parentSlug !== '' && $parentSlug !== 'home') {
                    $parentPrefix = $parentSlug.'/';
                }
            }

            $candidateLeaf = "{$cleanLeaf}-copy";
            $counter = 2;
            while (CmsSlug::hasConflict(Page::class, (string) $locale, $parentPrefix.$candidateLeaf)) {
                $candidateLeaf = "{$cleanLeaf}-copy-{$counter}";
                $counter++;
            }

            $result[(string) $locale] = $candidateLeaf;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $translations
     * @return array<string, string>
     */
    protected function generateUniqueLocalizedSlugs(string $modelClass, array $translations): array
    {
        $result = [];
        foreach ($translations as $locale => $slug) {
            if (! is_string($slug) || trim($slug) === '') {
                continue;
            }

            $result[(string) $locale] = CmsSlug::makeUniqueSlug(
                modelClass: $modelClass,
                locale: (string) $locale,
                baseSlug: $slug,
                suffix: 'copy',
                alwaysAppendSuffix: true,
            );
        }

        return $result;
    }
}

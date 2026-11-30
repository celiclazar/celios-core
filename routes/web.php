<?php

use Celios\Core\Http\Controllers\BlogController;
use Celios\Core\Http\Controllers\DocumentController;
use Celios\Core\Http\Controllers\FormSubmissionController;
use Celios\Core\Http\Controllers\NewsletterController;
use Celios\Core\Http\Controllers\SitemapController;
use Celios\Core\Http\Controllers\SocialAuthController;
use Celios\Core\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$configuredLocales = array_keys(config('locales.available', [
    'sr' => 'Srpski',
    'en' => 'English',
    'it' => 'Italiano',
]));
$localePattern = implode('|', array_map(
    static fn (string $code): string => preg_quote($code, '/'),
    array_filter($configuredLocales)
)) ?: 'sr|en|it';

$categoryPrefixes = Category::getRoutePrefixes();
$categoryPrefixPattern = implode('|', array_map(
    static fn (string $prefix): string => preg_quote($prefix, '/'),
    array_unique(array_filter(array_values($categoryPrefixes)))
)) ?: 'categories';

// ==========================================
// 1. LANGUAGE SWITCHER (same-origin Referer protection against open redirects)
// ==========================================
Route::get('/language/{locale}', function (Request $request, string $locale) {
    $locales = function_exists('active_locale_codes')
        ? active_locale_codes()
        : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));

    if (in_array($locale, $locales, true)) {
        session()->put('locale', $locale);
    } else {
        $locale = app()->getLocale();
    }

    $referer = $request->headers->get('referer');
    if (is_string($referer) && $referer !== '') {
        $refHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $reqHost = strtolower($request->getHost());
        $refScheme = strtolower((string) parse_url($referer, PHP_URL_SCHEME));

        if ($refHost === $reqHost && in_array($refScheme, ['http', 'https'], true)) {
            return redirect()->to($referer);
        }
    }

    return redirect()->to(url("/{$locale}"));
})->name('language.switch');

// ==========================================
// 2. BLOG
// ==========================================
Route::middleware('module:blog')->group(function () use ($localePattern, $categoryPrefixes, $categoryPrefixPattern) {
    Route::get('/{locale}/blog', [BlogController::class, 'index'])
        ->where('locale', $localePattern)
        ->name('blog.index.localized');

    Route::get('/{locale}/{category_prefix}/{category_slug}', [BlogController::class, 'category'])
        ->where('locale', $localePattern)
        ->where('category_prefix', $categoryPrefixPattern)
        ->where('category_slug', '.*')
        ->name('blog.category.localized_prefix');

    Route::get('/{locale}/blog/{category_prefix}/{category_slug}', [BlogController::class, 'category'])
        ->where('locale', $localePattern)
        ->where('category_prefix', $categoryPrefixPattern)
        ->where('category_slug', '.*')
        ->name('blog.category.localized_sub');

    Route::get('/{locale}/blog/category/{category_slug}', [BlogController::class, 'category'])
        ->where('locale', $localePattern)
        ->where('category_slug', '.*')
        ->name('blog.category.localized');

    Route::get('/{locale}/blog/{slug}', [BlogController::class, 'show'])
        ->where('locale', $localePattern)
        ->name('blog.show.localized');

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');

    foreach ($categoryPrefixes as $catLocale => $catPrefix) {
        Route::get('/'.ltrim($catPrefix, '/').'/{category_slug}', [BlogController::class, 'category'])
            ->where('category_slug', '.*')
            ->name('blog.category.'.$catLocale);
    }

    Route::get('/blog/category/{category_slug}', [BlogController::class, 'category'])
        ->where('category_slug', '.*')
        ->name('blog.category');

    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
});

// ==========================================
// 3. SITEMAP & SEO
// ==========================================
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('sitemap.robots');

// ==========================================
// 4. FORM SUBMISSIONS
// ==========================================
Route::middleware('module:forms')->group(function () use ($localePattern) {
    Route::post('/{locale}/forms/{slug}/submit', [FormSubmissionController::class, 'submit'])
        ->where('locale', $localePattern)
        ->middleware('throttle:form-submissions')
        ->name('forms.submit.localized');

    Route::post('/forms/{slug}/submit', [FormSubmissionController::class, 'submit'])
        ->middleware('throttle:form-submissions')
        ->name('forms.submit');

    Route::get('/admin/form-submissions/{id}/download/{key}', [FormSubmissionController::class, 'adminDownload'])
        ->middleware(['web', 'auth', 'admin.access'])
        ->name('admin.form-submissions.download');
});

// ==========================================
// 5. NEWSLETTER
// ==========================================
Route::middleware('module:newsletter')->group(function () use ($localePattern) {
    Route::post('/{locale}/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
        ->where('locale', $localePattern)
        ->middleware('throttle:newsletter-subscribe')
        ->name('newsletter.subscribe.localized');

    Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
        ->middleware('throttle:newsletter-subscribe')
        ->name('newsletter.subscribe');

    Route::get('/{locale}/newsletter/verify/{token}', [NewsletterController::class, 'verify'])
        ->where('locale', $localePattern)
        ->name('newsletter.verify.localized');

    Route::get('/newsletter/verify/{token}', [NewsletterController::class, 'verify'])
        ->name('newsletter.verify');

    Route::match(['get', 'post'], '/{locale}/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])
        ->where('locale', $localePattern)
        ->name('newsletter.unsubscribe.localized');

    Route::match(['get', 'post'], '/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])
        ->name('newsletter.unsubscribe');

    Route::post('/newsletter/unsubscribe-rfc/{token}', [NewsletterController::class, 'unsubscribeRfc'])
        ->name('newsletter.unsubscribe.rfc');

    Route::get('/newsletter/track/open/{token}', [NewsletterController::class, 'trackOpen'])
        ->name('newsletter.track.open');

    Route::get('/newsletter/track/click/{token}', [NewsletterController::class, 'trackClick'])
        ->name('newsletter.track.click');
});

// ==========================================
// 6. DOCUMENTS
// ==========================================
Route::middleware('module:documents')->group(function () use ($localePattern) {
    Route::get('/{locale}/documents', [DocumentController::class, 'index'])
        ->where('locale', $localePattern)
        ->name('documents.index.localized');

    Route::get('/{locale}/documents/category/{category_slug}', [DocumentController::class, 'category'])
        ->where('locale', $localePattern)
        ->name('documents.category.localized');

    Route::get('/{locale}/documents/{slug}/download', [DocumentController::class, 'download'])
        ->where('locale', $localePattern)
        ->name('documents.download.localized');

    Route::get('/documents/{document}/download-signed', [DocumentController::class, 'signedDownload'])
        ->middleware(['web', 'signed'])
        ->name('documents.download.signed');

    Route::get('/{locale}/documents/{slug}/preview', [DocumentController::class, 'preview'])
        ->where('locale', $localePattern)
        ->name('documents.preview.localized');

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/category/{category_slug}', [DocumentController::class, 'category'])->name('documents.category');
    Route::get('/documents/{slug}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/documents/{slug}/preview', [DocumentController::class, 'preview'])->name('documents.preview');

    // Admin direct actions
    Route::get('/admin/documents/{id}/download', [DocumentController::class, 'adminDownload'])
        ->middleware(['web', 'auth', 'admin.access'])
        ->name('documents.admin.download');

    Route::get('/admin/documents/{id}/preview', [DocumentController::class, 'adminPreview'])
        ->middleware(['web', 'auth', 'admin.access'])
        ->name('documents.admin.preview');
});

// ==========================================
// 7. SOCIAL OAUTH AUTHENTICATION
// ==========================================
Route::middleware('web')->group(function () {
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->name('auth.social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->name('auth.social.callback');
});

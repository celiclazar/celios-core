<?php

use Celios\Core\Http\Controllers\Api\V1\AuthController;
use Celios\Core\Http\Controllers\Api\V1\CategoryController;
use Celios\Core\Http\Controllers\Api\V1\DocumentCategoryController;
use Celios\Core\Http\Controllers\Api\V1\DocumentController;
use Celios\Core\Http\Controllers\Api\V1\FormController;
use Celios\Core\Http\Controllers\Api\V1\MediaController;
use Celios\Core\Http\Controllers\Api\V1\MenuController;
use Celios\Core\Http\Controllers\Api\V1\NewsletterController;
use Celios\Core\Http\Controllers\Api\V1\PageController;
use Celios\Core\Http\Controllers\Api\V1\PostController;
use Celios\Core\Http\Controllers\Api\V1\ProfileController;
use Celios\Core\Http\Controllers\Api\V1\RedirectController;
use Celios\Core\Http\Controllers\Api\V1\SectionController;
use Celios\Core\Http\Controllers\Api\V1\SettingsController;
use Celios\Core\Http\Controllers\Api\V1\SystemController;
use Celios\Core\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - V1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ==========================================
    // AUTHENTICATION & PROFILE
    // ==========================================
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:10,1');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:api-login');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:5,1');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:5,1');

        Route::middleware(['auth:sanctum', 'user.active'])->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    Route::middleware(['auth:sanctum', 'user.active', 'throttle:15,1'])->prefix('profile')->group(function () {
        Route::put('/', [ProfileController::class, 'update']);
        Route::put('/password', [ProfileController::class, 'updatePassword']);
        Route::delete('/', [ProfileController::class, 'destroy']);
    });

    // ==========================================
    // PUBLIC SETTINGS, PAGES & MENUS
    // ==========================================
    Route::get('/settings', [SettingsController::class, 'index']);
    Route::get('/pages', [PageController::class, 'index']);
    Route::get('/pages/home', [PageController::class, 'home']);
    Route::get('/pages/{slug}', [PageController::class, 'show'])->where('slug', '.*');

    Route::get('/menus', [MenuController::class, 'index']);
    Route::get('/menus/{key}', [MenuController::class, 'show']);

    // ==========================================
    // BLOG & CATEGORIES (PUBLIC)
    // ==========================================
    Route::middleware('module:blog')->group(function () {
        Route::get('/posts', [PostController::class, 'index']);
        Route::get('/posts/{slugOrId}', [PostController::class, 'show']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{slugOrId}', [CategoryController::class, 'show']);
    });

    // ==========================================
    // DOCUMENTS (PUBLIC)
    // ==========================================
    Route::middleware('module:documents')->group(function () {
        Route::get('/document-categories', [DocumentCategoryController::class, 'index']);
        Route::get('/document-categories/{slugOrId}', [DocumentCategoryController::class, 'show']);

        Route::get('/documents', [DocumentController::class, 'index']);
        Route::get('/documents/{slugOrId}', [DocumentController::class, 'show']);
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
            ->middleware('throttle:60,1');
        Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])
            ->middleware('throttle:60,1');
    });

    // ==========================================
    // FORMS (PUBLIC)
    // ==========================================
    Route::middleware('module:forms')->group(function () {
        Route::get('/forms/{slug}', [FormController::class, 'show']);
        Route::post('/forms/{slug}/submit', [FormController::class, 'submit'])
            ->middleware('throttle:form-submissions');
    });

    // ==========================================
    // NEWSLETTER (PUBLIC)
    // ==========================================
    Route::middleware('module:newsletter')->group(function () {
        Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
            ->middleware('throttle:newsletter-subscribe');
        Route::get('/newsletter/verify/{token}', [NewsletterController::class, 'verify'])
            ->middleware('throttle:20,1');
        Route::post('/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'])
            ->middleware('throttle:20,1');
    });

    // ==========================================
    // ADMIN / BACK-OFFICE ENDPOINTS
    // ==========================================
    Route::middleware(['auth:sanctum', 'admin.access'])->prefix('admin')->group(function () {

        // Settings
        Route::put('/settings', [SettingsController::class, 'update']);

        // Pages & Revisions
        Route::get('/pages', [PageController::class, 'adminIndex']);
        Route::post('/pages', [PageController::class, 'store']);
        Route::get('/pages/{page}', [PageController::class, 'adminShow']);
        Route::put('/pages/{page}', [PageController::class, 'update']);
        Route::delete('/pages/{page}', [PageController::class, 'destroy']);
        Route::post('/pages/{page}/draft', [PageController::class, 'saveDraft']);
        Route::post('/pages/{page}/publish', [PageController::class, 'publish']);
        Route::get('/pages/{page}/revisions', [PageController::class, 'revisions']);
        Route::post('/pages/{page}/revisions/{revision}/restore', [PageController::class, 'restoreRevision']);

        // Global Reusable Sections
        Route::get('/sections', [SectionController::class, 'adminIndex']);
        Route::post('/sections', [SectionController::class, 'store']);
        Route::get('/sections/{section}', [SectionController::class, 'adminShow']);
        Route::put('/sections/{section}', [SectionController::class, 'update']);
        Route::delete('/sections/{section}', [SectionController::class, 'destroy']);

        // Menus & Menu Items
        Route::get('/menus', [MenuController::class, 'adminIndex']);
        Route::post('/menus', [MenuController::class, 'store']);
        Route::get('/menus/{menu}', [MenuController::class, 'adminShow']);
        Route::put('/menus/{menu}', [MenuController::class, 'update']);
        Route::delete('/menus/{menu}', [MenuController::class, 'destroy']);
        Route::post('/menus/{menu}/items', [MenuController::class, 'storeItem']);
        Route::put('/menus/{menu}/items/{item}', [MenuController::class, 'updateItem']);
        Route::delete('/menus/{menu}/items/{item}', [MenuController::class, 'destroyItem']);

        // Media Library
        Route::get('/media', [MediaController::class, 'index']);
        Route::post('/media', [MediaController::class, 'store']);
        Route::get('/media/{media}', [MediaController::class, 'show']);
        Route::delete('/media/{media}', [MediaController::class, 'destroy']);

        // Users
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        // System (Activity Logs & Notifications)
        Route::get('/activities', [SystemController::class, 'activities'])
            ->middleware('module:activity_log');
        Route::get('/notifications', [SystemController::class, 'notifications']);
        Route::post('/notifications/{id}/read', [SystemController::class, 'markNotificationRead']);

        // Redirects
        Route::get('/redirects', [RedirectController::class, 'index']);
        Route::post('/redirects', [RedirectController::class, 'store']);
        Route::post('/redirects/import', [RedirectController::class, 'import']);
        Route::get('/redirects/{redirect}', [RedirectController::class, 'show']);
        Route::put('/redirects/{redirect}', [RedirectController::class, 'update']);
        Route::delete('/redirects/{redirect}', [RedirectController::class, 'destroy']);

        // Blog & Categories
        Route::middleware('module:blog')->group(function () {
            Route::get('/posts', [PostController::class, 'adminIndex']);
            Route::post('/posts', [PostController::class, 'store']);
            Route::get('/posts/{post}', [PostController::class, 'adminShow']);
            Route::put('/posts/{post}', [PostController::class, 'update']);
            Route::delete('/posts/{post}', [PostController::class, 'destroy']);

            Route::get('/categories', [CategoryController::class, 'adminIndex']);
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::get('/categories/{category}', [CategoryController::class, 'adminShow']);
            Route::put('/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
        });

        // Documents & Document Categories
        Route::middleware('module:documents')->group(function () {
            Route::get('/document-categories', [DocumentCategoryController::class, 'adminIndex']);
            Route::post('/document-categories', [DocumentCategoryController::class, 'store']);
            Route::get('/document-categories/{documentCategory}', [DocumentCategoryController::class, 'adminShow']);
            Route::put('/document-categories/{documentCategory}', [DocumentCategoryController::class, 'update']);
            Route::delete('/document-categories/{documentCategory}', [DocumentCategoryController::class, 'destroy']);

            Route::get('/documents', [DocumentController::class, 'adminIndex']);
            Route::post('/documents', [DocumentController::class, 'store']);
            Route::get('/documents/{document}', [DocumentController::class, 'adminShow']);
            Route::put('/documents/{document}', [DocumentController::class, 'update']);
            Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);
        });

        // Forms & Submissions
        Route::middleware('module:forms')->group(function () {
            Route::get('/forms', [FormController::class, 'index']);
            Route::post('/forms', [FormController::class, 'store']);
            Route::get('/forms/{form}', [FormController::class, 'adminShow']);
            Route::put('/forms/{form}', [FormController::class, 'update']);
            Route::delete('/forms/{form}', [FormController::class, 'destroy']);

            Route::get('/forms/{form}/submissions', [FormController::class, 'submissions']);
            Route::post('/forms/{form}/submissions/{submission}/read', [FormController::class, 'markSubmissionRead']);
            Route::delete('/forms/{form}/submissions/{submission}', [FormController::class, 'destroySubmission']);
        });

        // Newsletter Subscribers & Campaigns
        Route::middleware('module:newsletter')->group(function () {
            Route::get('/newsletter/subscribers', [NewsletterController::class, 'subscribers']);
            Route::delete('/newsletter/subscribers/{subscriber}', [NewsletterController::class, 'destroySubscriber']);

            Route::get('/newsletter/campaigns', [NewsletterController::class, 'campaigns']);
            Route::post('/newsletter/campaigns', [NewsletterController::class, 'storeCampaign']);
            Route::get('/newsletter/campaigns/{campaign}', [NewsletterController::class, 'showCampaign']);
            Route::put('/newsletter/campaigns/{campaign}', [NewsletterController::class, 'updateCampaign']);
            Route::delete('/newsletter/campaigns/{campaign}', [NewsletterController::class, 'destroyCampaign']);
        });
    });

});

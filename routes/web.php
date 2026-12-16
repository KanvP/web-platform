<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\IncidentCategoryController as AdminIncidentCategoryController;
use App\Http\Controllers\Admin\IncidentReportController as AdminIncidentReportController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WidgetController;
use App\Http\Controllers\Frontend\CategoryController;
use App\Http\Controllers\Frontend\ChatbotController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\IncidentReportController;
use App\Http\Controllers\Frontend\LocaleController;
use App\Http\Controllers\Frontend\NewsController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\SitemapController;
use App\Http\Controllers\Frontend\TagController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::post('locale', LocaleController::class)
    ->middleware('throttle:60,1')
    ->name('locale.switch');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('category/{category:slug}', CategoryController::class)->name('category.show');
Route::get('tag/{tag:slug}', TagController::class)->name('tag.show');
Route::get('news/{post:slug}', NewsController::class)->name('news.show');
Route::get('search', SearchController::class)
    ->middleware('throttle:60,1')
    ->name('search');
Route::get('report', [IncidentReportController::class, 'create'])
    ->middleware('throttle:30,1')
    ->name('report.create');
Route::post('report', [IncidentReportController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('report.store');
Route::post('chat', ChatbotController::class)
    ->middleware('throttle:20,1')
    ->name('chat.send');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function (Request $request) {
        return $request->user()?->canAccessAdmin()
            ? redirect('/admin')
            : to_route('home');
    })->name('dashboard');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin,editor')
        ->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');

            Route::post('categories/reorder', [AdminCategoryController::class, 'reorder'])->name('categories.reorder');
            Route::resource('categories', AdminCategoryController::class)->except(['show', 'create', 'edit']);
            Route::resource('posts', PostController::class)->except('show');
            Route::resource('tags', AdminTagController::class)->except(['show', 'create', 'edit']);
            Route::post('media/quick-upload', [MediaController::class, 'quickUpload'])
                ->middleware('throttle:30,1')
                ->name('media.quick-upload');
            Route::post('media', [MediaController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('media.store');
            Route::resource('media', MediaController::class)->only(['index', 'update', 'destroy']);
            Route::post('menus/reorder', [MenuController::class, 'reorder'])->name('menus.reorder');
            Route::resource('menus', MenuController::class)->except(['show', 'create', 'edit']);
            Route::post('widgets/reorder', [WidgetController::class, 'reorder'])->name('widgets.reorder');
            Route::resource('widgets', WidgetController::class)->except(['show', 'create', 'edit']);
            Route::get('reports', [AdminIncidentReportController::class, 'index'])->name('reports.index');
            Route::put('reports/{report}', [AdminIncidentReportController::class, 'update'])->name('reports.update');
            Route::delete('reports/{report}', [AdminIncidentReportController::class, 'destroy'])->name('reports.destroy');
            Route::get('reports/attachments/{attachment}', [AdminIncidentReportController::class, 'downloadAttachment'])->name('reports.attachments.download');
            Route::post('report-categories/reorder', [AdminIncidentCategoryController::class, 'reorder'])->name('report-categories.reorder');
            Route::post('report-categories', [AdminIncidentCategoryController::class, 'store'])->name('report-categories.store');
            Route::put('report-categories/{incidentCategory}', [AdminIncidentCategoryController::class, 'update'])->name('report-categories.update');
            Route::delete('report-categories/{incidentCategory}', [AdminIncidentCategoryController::class, 'destroy'])->name('report-categories.destroy');

            Route::middleware('role:admin')->group(function () {
                Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
                Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
                Route::post('settings/test-ai', [SettingController::class, 'testAi'])
                    ->middleware('throttle:10,1')
                    ->name('settings.test-ai');
            });
        });
});

require __DIR__.'/settings.php';

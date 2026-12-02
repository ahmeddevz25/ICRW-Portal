<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CmsPageController;
use App\Http\Controllers\Admin\CmsSectionController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\WorkshopController;
use App\Http\Controllers\Admin\WorkshopRegistrationController;
use App\Http\Controllers\Admin\CurriculumTopicController;
use App\Http\Controllers\Admin\VisitorAnalyticsController;
use App\Http\Controllers\WorkshopEnrollmentController;
use App\Http\Controllers\Student\StudentAuthController;
use App\Http\Controllers\Student\StudentDashboardController;

/*
|--------------------------------------------------------------------------
| Public Web Routes & SEO Sitemap
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/faculty', [HomeController::class, 'faculty'])->name('faculty');
Route::get('/workshop-details', [HomeController::class, 'workshopDetails'])->name('workshop.details');
Route::get('/page/{slug}', [HomeController::class, 'customPage'])->name('cms.page.show');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');

// Subfolder /demo support for public frontend
Route::prefix('demo')->group(function () {
    Route::get('/', [HomeController::class, 'index']);
    Route::get('/faculty', [HomeController::class, 'faculty']);
    Route::get('/workshop-details', [HomeController::class, 'workshopDetails']);
    Route::get('/page/{slug}', [HomeController::class, 'customPage']);
    Route::get('/sitemap.xml', [SitemapController::class, 'sitemap']);
});

// Public Student Workshop Enrollment & Payment Modal
Route::controller(WorkshopEnrollmentController::class)->group(function () {
    Route::get('/api/workshops/{id}/info', 'getWorkshopInfo')->name('public.workshops.info')->middleware('throttle:60,1');
    Route::post('/workshops/enroll', 'register')->name('public.workshops.enroll')->middleware('throttle:10,1');
});

// Student Authentication & Virtual Campus Routes
Route::controller(StudentAuthController::class)->group(function () {
    Route::post('/student/login', 'login')->name('student.login')->middleware('throttle:10,1');
    Route::post('/student/register', 'register')->name('student.register')->middleware('throttle:6,1');
    Route::match(['get', 'post'], '/student/logout', 'logout')->name('student.logout');
});

// Authenticated Student Virtual Campus / Portal
Route::middleware(['auth'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    Route::post('/profile', [StudentDashboardController::class, 'updateProfile'])->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| Administrative Executive SaaS Portal Routes
|--------------------------------------------------------------------------
*/

// Direct Redirects to /admin/login
Route::get('admin', fn() => redirect()->route('login'));
Route::get('login', fn() => redirect()->route('login'));

// Guest Auth Routes
Route::controller(AdminController::class)->group(function () {
    Route::get('admin/login', 'LoginForm')->name('login');
    Route::post('admin/login', 'login')->name('login.submit')->middleware('throttle:10,1');
});

// Authenticated Admin Routes
Route::middleware(['admin.auth'])->group(function () {

    // Dashboard, Logout & System Utilities
    Route::controller(AdminController::class)->group(function () {
        Route::get('admin/dashboard', 'index')->name('dashboard');
        Route::post('admin/keep-alive', 'keepAlive')->name('admin.keep-alive');
        Route::post('logout', 'logout')->name('logout');
        Route::match(['get', 'post'], 'clear-cache', 'clearcache')->name('clearcache')->middleware('permission:settings.edit');
        Route::post('site-down', 'siteDown')->name('site.down')->middleware('permission:settings.edit');
        Route::post('site-up', 'siteUp')->name('site.up')->middleware('permission:settings.edit');
    });

    // Users Management
    Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('permission:users.view');
        Route::post('/', 'store')->name('store')->middleware('permission:users.create');
        Route::put('/{id}', 'update')->name('update')->middleware('permission:users.edit');
        Route::delete('/delete/{id}', 'destroy')->name('destroy')->middleware('permission:users.delete');
        Route::patch('/{user}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware('permission:users.edit');
    });

    Route::prefix('admin/users')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:users.view');
        Route::post('/', 'store')->middleware('permission:users.create');
        Route::put('/{id}', 'update')->middleware('permission:users.edit');
        Route::delete('/delete/{id}', 'destroy')->middleware('permission:users.delete');
    });

    // Roles Management (Supports both 'roles' and 'roles.index')
    Route::prefix('roles')->controller(RoleController::class)->group(function () {
        Route::get('/', 'index')->name('roles')->middleware('permission:roles.view');
        Route::get('/list', 'index')->name('roles.index')->middleware('permission:roles.view');
        Route::post('/store', 'store')->name('roles.store')->middleware('permission:roles.create');
        Route::get('/{id}/edit', 'edit')->name('roles.edit')->middleware('permission:roles.edit');
        Route::match(['post', 'put'], '/{id}/update', 'update')->name('roles.update')->middleware('permission:roles.edit');
        Route::delete('/{id}/delete', 'destroy')->name('roles.delete')->middleware('permission:roles.delete');
    });

    Route::prefix('admin/roles')->controller(RoleController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:roles.view');
        Route::post('/store', 'store')->middleware('permission:roles.create');
        Route::match(['post', 'put'], '/{id}/update', 'update')->middleware('permission:roles.edit');
        Route::delete('/{id}/delete', 'destroy')->middleware('permission:roles.delete');
    });

    // Permissions Management (Supports both 'permissions' and 'permissions.index')
    Route::prefix('permissions')->controller(PermissionController::class)->group(function () {
        Route::get('/', 'index')->name('permissions')->middleware('permission:permissions.view');
        Route::get('/list', 'index')->name('permissions.index')->middleware('permission:permissions.view');
        Route::post('/store', 'store')->name('permissions.store')->middleware('permission:permissions.create');
        Route::get('/edit/{id}', 'edit')->name('permissions.edit')->middleware('permission:permissions.edit');
        Route::match(['post', 'put'], '/update/{id}', 'update')->name('permissions.update')->middleware('permission:permissions.edit');
        Route::delete('/delete/{id}', 'destroy')->name('permissions.delete')->middleware('permission:permissions.delete');
    });

    Route::prefix('admin/permissions')->controller(PermissionController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:permissions.view');
        Route::post('/store', 'store')->middleware('permission:permissions.create');
        Route::match(['post', 'put'], '/update/{id}', 'update')->middleware('permission:permissions.edit');
        Route::delete('/delete/{id}', 'destroy')->middleware('permission:permissions.delete');
    });

    // Content Management System (Pages -> Sections) & Global SEO Settings
    Route::prefix('admin/cms')->name('cms.')->group(function () {
        // Pages Management
        Route::prefix('pages')->name('pages.')->controller(CmsPageController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('permission:cms.view');
            Route::post('/', 'store')->name('store')->middleware('permission:cms.create');
            Route::get('/{page}', 'show')->name('show')->middleware('permission:cms.view');
            Route::match(['post', 'put'], '/{page}', 'update')->name('update')->middleware('permission:cms.edit');
            Route::patch('/{page}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware('permission:cms.edit');
            Route::delete('/{page}/delete', 'destroy')->name('destroy')->middleware('permission:cms.delete');
        });

        // Page Sections Management
        Route::prefix('pages/{page}/sections')->name('sections.')->controller(CmsSectionController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('permission:cms.view');
            Route::get('/create', 'create')->name('create')->middleware('permission:cms.create');
            Route::post('/', 'store')->name('store')->middleware('permission:cms.create');
            Route::get('/{section}/edit', 'edit')->name('edit')->middleware('permission:cms.edit');
            Route::match(['post', 'put'], '/{section}', 'update')->name('update')->middleware('permission:cms.edit');
            Route::patch('/{section}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware('permission:cms.edit');
            Route::post('/reorder', 'reorder')->name('reorder')->middleware('permission:cms.edit');
            Route::delete('/{section}/delete', 'destroy')->name('destroy')->middleware('permission:cms.delete');
        });

        // Global Site Settings & SEO Defaults
        Route::prefix('settings')->name('settings.')->controller(SiteSettingController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('permission:settings.view');
            Route::post('/', 'update')->name('update')->middleware('permission:settings.edit');
        });
    });

    // Curriculum & Academic Services Management
    Route::prefix('admin/curriculum')->name('curriculum.')->controller(CurriculumTopicController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('permission:curriculum.view');
        Route::post('/', 'store')->name('store')->middleware('permission:curriculum.create');
        Route::get('/{id}', 'show')->name('show')->middleware('permission:curriculum.view');
        Route::match(['post', 'put'], '/{id}', 'update')->name('update')->middleware('permission:curriculum.edit');
        Route::post('/{id}/toggle-active', 'toggleActive')->name('toggle-active')->middleware('permission:curriculum.edit');
        Route::delete('/{id}', 'destroy')->name('destroy')->middleware('permission:curriculum.delete');
    });

    // Workshops Management
    Route::prefix('admin/workshops')->name('workshops.')->controller(WorkshopController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('permission:workshops.view');
        Route::post('/', 'store')->name('store')->middleware('permission:workshops.create');
        Route::post('/generate-meeting', 'generateMeeting')->name('generate-meeting')->middleware('permission:workshops.create');
        Route::get('/{id}', 'show')->name('show')->middleware('permission:workshops.view');
        Route::match(['post', 'put'], '/{id}', 'update')->name('update')->middleware('permission:workshops.edit');
        Route::patch('/{id}/toggle-featured', 'toggleFeatured')->name('toggle-featured')->middleware('permission:workshops.edit');
        Route::patch('/{id}/toggle-active', 'toggleActive')->name('toggle-active')->middleware('permission:workshops.edit');
        Route::delete('/{id}/delete', 'destroy')->name('destroy')->middleware('permission:workshops.delete');
    });

    // Workshop Registrations & Payment Desk
    Route::prefix('admin/registrations')->name('registrations.')->controller(WorkshopRegistrationController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('permission:registrations.view');
        Route::get('/live-poll', 'livePoll')->name('live-poll')->middleware('permission:registrations.view');
        Route::get('/export/csv', 'export')->name('export')->middleware('permission:registrations.export');
        Route::get('/{id}', 'show')->name('show')->middleware('permission:registrations.view');
        Route::post('/{id}/verify', 'verifyPayment')->name('verify')->middleware('permission:registrations.verify');
        Route::post('/{id}/reject', 'rejectPayment')->name('reject')->middleware('permission:registrations.verify');
    });

    // Audit Trail Activity Logs
    Route::prefix('admin/logs')->name('logs.')->controller(ActivityLogController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('permission:logs.view');
        Route::get('/{log}', 'show')->name('show')->middleware('permission:logs.view');
        Route::post('/clear', 'clear')->name('clear')->middleware('permission:logs.clear');
    });

    // Website Visitor Analytics
    Route::prefix('admin/visitors')->name('visitors.')->controller(VisitorAnalyticsController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('permission:logs.view');
        Route::get('/export/csv', 'export')->name('export')->middleware('permission:logs.view');
        Route::post('/clear', 'clear')->name('clear')->middleware('permission:logs.clear');
    });

    Route::prefix('logs')->controller(ActivityLogController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:logs.view');
        Route::get('/{log}', 'show')->middleware('permission:logs.view');
        Route::post('/clear', 'clear')->middleware('permission:logs.clear');
    });

    // Alias routes for testing and backwards compatibility (strictly permission-protected)
    Route::name('admin.')->group(function () {
        Route::get('admin/login-alias', fn() => redirect()->route('login'))->name('login');
        Route::get('admin/dash', [AdminController::class, 'index'])->name('dashboard');
        Route::get('admin/users-list', [UserController::class, 'index'])->name('users.index')->middleware('permission:users.view');
        Route::get('admin/roles-list', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.view');
        Route::get('admin/perms-list', [PermissionController::class, 'index'])->name('permissions.index')->middleware('permission:permissions.view');
        Route::post('admin/cache-clear', [AdminController::class, 'clearcache'])->name('cache.clear')->middleware('permission:settings.edit');
    });
});

// Demo subfolder support (/demo/admin) - strictly permission-protected & rate-limited
Route::prefix('demo')->group(function () {
    Route::get('admin', fn() => redirect('demo/admin/login'));
    Route::get('admin/login', [AdminController::class, 'LoginForm']);
    Route::post('admin/login', [AdminController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['admin.auth'])->group(function () {
        Route::get('admin/dashboard', [AdminController::class, 'index']);
        Route::get('admin/users', [UserController::class, 'index'])->middleware('permission:users.view');
        Route::get('admin/roles', [RoleController::class, 'index'])->middleware('permission:roles.view');
        Route::get('admin/permissions', [PermissionController::class, 'index'])->middleware('permission:permissions.view');
        Route::get('admin/logs', [ActivityLogController::class, 'index'])->middleware('permission:logs.view');
        Route::match(['get', 'post'], 'admin/clear-cache', [AdminController::class, 'clearcache'])->middleware('permission:settings.edit');
    });
});

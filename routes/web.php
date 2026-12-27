<?php

use App\Http\Controllers\AppDownloadController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LlmsController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\MaintenanceMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(MaintenanceMiddleware::class)->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/blog', [HomeController::class, 'blog'])->name('blog');
    Route::get('/blog/{slug}', [HomeController::class, 'blogShow'])->name('blog.show');
    Route::get('/category/{slug}', [HomeController::class, 'categoryShow'])->name('category.show');
    Route::get('/project', [HomeController::class, 'projects'])->name('projects');
    Route::get('/project/{slug}', [HomeController::class, 'projectShow'])->name('project.show');

    // Plural aliases (zero broken URLs for /projects and /projects/{slug})
    Route::redirect('/projects', '/project', 301);
    Route::get('/projects/{slug}', fn (string $slug) => redirect()->route('project.show', ['slug' => $slug], 301));

    // Services & Videos Library (_lagcy integrated + SEO landing pages)
    Route::get('/services', [HomeController::class, 'servicesIndex'])->name('services.index');
    Route::get('/services/{slug}', [HomeController::class, 'serviceShow'])->name('services.show');
    Route::get('/videos', [HomeController::class, 'videos'])->name('videos.index');
    Route::get('/videos/{slug}', [HomeController::class, 'videoShow'])->name('videos.show');

    // Public Static Pages
    Route::get('/about', [HomeController::class, 'about'])->name('about');
    Route::get('/contact', [HomeController::class, 'showContactForm'])->name('contact');
    Route::get('/terms', [HomeController::class, 'terms'])->name('terms');
    Route::get('/privacy', [HomeController::class, 'privacy'])->name('privacy');
    Route::get('/api-docs', [HomeController::class, 'apiDocs'])->name('api.docs');

    // Legacy _lagcy PHP URL Compatibility (Zero Broken URLs)
    Route::get('/services.php', function (Request $request) {
        $query = $request->getQueryString();
        return redirect('/services' . ($query ? '?' . $query : ''), 301);
    });
    Route::redirect('/contact.php', '/contact', 301);
    Route::post('/contact-handler.php', [HomeController::class, 'contact'])
        ->middleware('throttle:5,1');

    // Secure Contact Form Submission with Throttling (Supports AJAX JSON & Redirect)
    Route::post('/contact', [HomeController::class, 'contact'])
        ->name('contact.store')
        ->middleware('throttle:5,1');

    // Direct Service Landing Pages (/{slug})
    Route::get('/{slug}', [HomeController::class, 'serviceShow'])
        ->where('slug', '^(?!admin$|login$|logout$|sitemap$|services$|videos$|blog$|project$|projects$|category$|about$|contact$|terms$|privacy$|api-docs$|llms$|feed$|rss$|api$|up$)[a-zA-Z0-9\-]+$')
        ->name('services.direct');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware('guest');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/download/android-app', [AppDownloadController::class, 'android'])->name('app.download');

// Search Engine Sitemaps & RSS Feed
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-categories.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-projects.xml', [SitemapController::class, 'projects'])->name('sitemap.projects');
Route::get('/sitemap-blogs.xml', [SitemapController::class, 'blogs'])->name('sitemap.blogs');
Route::get('/sitemap-images.xml', [SitemapController::class, 'images'])->name('sitemap.images');
Route::get('/sitemap-videos.xml', [SitemapController::class, 'videos'])->name('sitemap.videos');
Route::get('/sitemap-local.xml', [SitemapController::class, 'local'])->name('sitemap.local');
Route::get('/feed.xml', [SitemapController::class, 'feed'])->name('feed.xml');
Route::get('/rss.xml', [SitemapController::class, 'feed'])->name('rss.xml');

// AI Search Engine Discovery (llms.txt)
Route::get('/llms.txt', [LlmsController::class, 'index'])->name('llms.txt');
Route::get('/llms-full.txt', [LlmsController::class, 'full'])->name('llms.full');

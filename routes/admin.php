<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AlbumController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\StatController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Admin\WhyChooseUsController;
use App\Http\Controllers\Admin\ProcessStepController;
use App\Http\Controllers\Admin\HeroSettingController;
use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AppReleaseController;
use App\Http\Controllers\Admin\CallScheduleController;
use App\Http\Controllers\Admin\LeadAdminController;
use App\Http\Controllers\Admin\PushNotificationController;
use App\Http\Controllers\Admin\RoleAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\ServicesSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/frontend-manage', [DashboardController::class, 'frontendManage'])->name('frontend-manage');

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

Route::resource('skills', SkillController::class)->except('show');
Route::resource('projects', ProjectController::class)->except('show');
Route::resource('albums', AlbumController::class)->except('show');
Route::resource('posts', PostController::class)->except('show');
Route::resource('categories', CategoryController::class)->except('show');
Route::resource('social-links', SocialLinkController::class)->except('show');
Route::resource('stats', StatController::class)->except('show');
Route::resource('services', ServiceController::class)->except('show');
Route::resource('videos', VideoController::class)->except('show');
Route::resource('plans', PlanController::class)->except('show');
Route::resource('testimonials', TestimonialController::class)->except('show');
Route::resource('why-choose-uses', WhyChooseUsController::class)->except('show');
Route::resource('process-steps', ProcessStepController::class)->except('show');
Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
Route::get('/contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show');
Route::post('/contacts/{contact}/mark-replied', [ContactController::class, 'markReplied'])->name('contacts.mark-replied');
Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

// Lead Management & Opportunity Acquisition Routes (Rule 2, 12, 14)
Route::get('/leads', [LeadAdminController::class, 'index'])->name('leads.index');
Route::delete('/leads/bulk-delete', [LeadAdminController::class, 'bulkDestroy'])->name('leads.bulk-destroy');
Route::post('/leads/bulk-assign', [LeadAdminController::class, 'bulkAssign'])->name('leads.bulk-assign');
Route::get('/leads/{id}', [LeadAdminController::class, 'show'])->name('leads.show');
Route::patch('/leads/{id}/status', [LeadAdminController::class, 'updateStatus'])->name('leads.status');
Route::post('/leads/{id}/analyze', [LeadAdminController::class, 'analyze'])->name('leads.analyze');
Route::get('/leads/{id}/audit/pdf', [LeadAdminController::class, 'auditPdf'])->name('leads.audit.pdf');
Route::post('/leads/{id}/audit/pdf/save', [LeadAdminController::class, 'saveAuditPdf'])->name('leads.audit.save');
Route::get('/leads/{id}/audit/files/{filename}', [LeadAdminController::class, 'downloadSavedAudit'])->name('leads.audit.file.download');
Route::delete('/leads/{id}/audit/files/{filename}', [LeadAdminController::class, 'deleteSavedAudit'])->name('leads.audit.file.destroy');
Route::post('/leads/{id}/proposals', [LeadAdminController::class, 'storeProposal'])->name('leads.proposals.store');
Route::post('/leads/{id}/proposals/{proposal}/approve', [LeadAdminController::class, 'approveProposal'])->name('leads.proposals.approve');
Route::delete('/leads/{id}', [LeadAdminController::class, 'destroy'])->name('leads.destroy');

// Customer Call Schedules & Follow-Up Reminders
Route::get('/call-schedules', [CallScheduleController::class, 'index'])->name('call-schedules.index');
Route::get('/call-schedules/due-reminders', [CallScheduleController::class, 'dueReminders'])->name('call-schedules.due-reminders');
Route::post('/call-schedules', [CallScheduleController::class, 'store'])->name('call-schedules.store');
Route::put('/call-schedules/{id}', [CallScheduleController::class, 'update'])->name('call-schedules.update');
Route::patch('/call-schedules/{id}/status', [CallScheduleController::class, 'updateStatus'])->name('call-schedules.status');
Route::post('/call-schedules/{id}/send-email', [CallScheduleController::class, 'sendEmailReminder'])->name('call-schedules.send-email');
Route::delete('/call-schedules/{id}', [CallScheduleController::class, 'destroy'])->name('call-schedules.destroy');

// Self-Hosted Web Push Notification Endpoints (No third-party API)
Route::get('/notifications/push/vapid-key', [PushNotificationController::class, 'vapidKey'])->name('push.vapid-key');
Route::post('/notifications/push/subscribe', [PushNotificationController::class, 'subscribe'])->name('push.subscribe');
Route::delete('/notifications/push/unsubscribe', [PushNotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
Route::post('/notifications/push/test', [PushNotificationController::class, 'sendTest'])->name('push.test');

// API Tokens Management for LeadHarvest Extension & External Clients
Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
Route::delete('/api-tokens/{id}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');

Route::middleware('role:super-admin,admin')->group(function () {
    // Team Users, Roles & Permissions Management
    Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserAdminController::class, 'create'])->name('users.create');
    Route::post('/users', [UserAdminController::class, 'store'])->name('users.store');
    Route::get('/users/{id}/edit', [UserAdminController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}', [UserAdminController::class, 'update'])->name('users.update');
    Route::patch('/users/{id}/toggle-active', [UserAdminController::class, 'toggleActive'])->name('users.toggle-active');
    Route::delete('/users/{id}', [UserAdminController::class, 'destroy'])->name('users.destroy');

    Route::get('/roles', [RoleAdminController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleAdminController::class, 'store'])->name('roles.store');
    Route::put('/roles/{id}/permissions', [RoleAdminController::class, 'updatePermissions'])->name('roles.permissions');
    Route::delete('/roles/{id}', [RoleAdminController::class, 'destroy'])->name('roles.destroy');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/flush-cache', [SettingController::class, 'flushCache'])->name('settings.flush-cache');
    Route::post('/settings/test-email', [SettingController::class, 'testEmail'])->name('settings.test-email');

    Route::get('/hero-settings', [HeroSettingController::class, 'edit'])->name('hero-settings.edit');
    Route::put('/hero-settings', [HeroSettingController::class, 'update'])->name('hero-settings.update');

    Route::get('/services-settings', [ServicesSettingController::class, 'edit'])->name('services-settings.edit');
    Route::put('/services-settings', [ServicesSettingController::class, 'update'])->name('services-settings.update');

    // Android Release APK Management (Upload, Version, Activate, Delete)
    Route::get('/app-releases', [AppReleaseController::class, 'index'])->name('app-releases.index');
    Route::post('/app-releases', [AppReleaseController::class, 'store'])->name('app-releases.store');
    Route::post('/app-releases/chunk', [AppReleaseController::class, 'uploadChunk'])->name('app-releases.chunk');
    Route::patch('/app-releases/{appRelease}/activate', [AppReleaseController::class, 'activate'])->name('app-releases.activate');
    Route::get('/app-releases/{appRelease}/download', [AppReleaseController::class, 'download'])->name('app-releases.download');
    Route::delete('/app-releases/{appRelease}', [AppReleaseController::class, 'destroy'])->name('app-releases.destroy');
});

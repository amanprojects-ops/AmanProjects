<?php

use App\Http\Controllers\Api\V1\AdminHubApiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CallScheduleApiController;
use App\Http\Controllers\Api\V1\ContactApiController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\ServiceCatalogController;
use App\Http\Controllers\Api\V1\TeamApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Version 1
|--------------------------------------------------------------------------
|
| All API endpoints are versioned with the prefix /api/v1/
| Authenticated routes utilize Laravel Sanctum Bearer tokens.
|
*/

Route::prefix('v1')->group(function () {

    // Public Connectivity Check (used by Android App & Chrome Extension)
    Route::get('/ping', function () {
        return response()->json([
            'status'      => 'success',
            'app'         => config('app.name', 'AmanProjects'),
            'api_version' => 'v1',
            'timestamp'   => now()->toIso8601String(),
        ]);
    });

    // Public Latest Android Release Check (used by In-App Auto-Updater)
    Route::get('/app/latest', function () {
        $release = \App\Models\AppRelease::latestActive('android');
        if (!$release || !$release->fileExists()) {
            return response()->json([
                'status' => 'success',
                'data'   => null,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'platform'        => $release->platform,
                'version_name'    => $release->version_name,
                'version_code'    => (int) $release->version_code,
                'file_size'       => (int) $release->file_size,
                'formatted_size'  => $release->formatted_size,
                'release_notes'   => $release->release_notes ?? '',
                'sha256_checksum' => $release->sha256_checksum,
                'download_url'    => route('app.download'),
                'released_at'     => $release->created_at?->toIso8601String(),
            ],
        ]);
    });

    // Public Authentication Endpoint (throttled)
    Route::post('/auth/token', [AuthController::class, 'token'])
        ->middleware('throttle:10,1');

    // Protected API Endpoints (Sanctum Authenticated)
    Route::middleware('auth:sanctum')->group(function () {

        // Session & Operator Profile
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/revoke', [AuthController::class, 'revoke']);
        Route::put('/profile', [AdminHubApiController::class, 'updateProfile']);

        // Dashboard Overview (RBAC-scoped)
        Route::get('/dashboard', [DashboardApiController::class, 'index']);

        // Service Catalog Reference
        Route::get('/services', [ServiceCatalogController::class, 'index']);

        // Lead Synchronization & Management
        Route::prefix('leads')->group(function () {
            Route::post('/sync', [LeadController::class, 'sync'])
                ->middleware('throttle:60,1');

            Route::post('/validate-contact', [LeadController::class, 'validateContact'])
                ->middleware('throttle:60,1');

            // Static bulk & lookup routes BEFORE /{id}
            Route::get('/caller-directory', [LeadController::class, 'callerDirectory']);
            Route::get('/lookup-phone', [LeadController::class, 'lookupPhone']);
            Route::post('/bulk-assign', [LeadController::class, 'bulkAssign']);
            Route::post('/bulk-delete', [LeadController::class, 'bulkDestroy']);
            Route::delete('/bulk-delete', [LeadController::class, 'bulkDestroy']);

            Route::get('/', [LeadController::class, 'index']);
            Route::get('/{id}', [LeadController::class, 'show']);
            Route::patch('/{id}/status', [LeadController::class, 'updateStatus']);
            Route::post('/{id}/mark-viewed', [LeadController::class, 'markViewed']);
            Route::post('/{id}/call-logs', [LeadController::class, 'storeCallLog']);
            Route::delete('/{id}', [LeadController::class, 'destroy']);

            Route::post('/{id}/analyze', [LeadController::class, 'analyze']);
            Route::get('/{id}/audit/pdf', [LeadController::class, 'auditPdf']);
            Route::post('/{id}/proposals', [LeadController::class, 'createProposal']);
            Route::post('/{id}/proposals/{proposal}/approve', [LeadController::class, 'approveProposal']);
            Route::post('/{id}/opt-out', [LeadController::class, 'optOut']);
        });

        // Customer Call Schedules & Follow-Up Reminders
        Route::prefix('call-schedules')->group(function () {
            Route::get('/', [CallScheduleApiController::class, 'index']);
            Route::get('/due-reminders', [CallScheduleApiController::class, 'dueReminders']);
            Route::post('/', [CallScheduleApiController::class, 'store']);
            Route::put('/{id}', [CallScheduleApiController::class, 'update']);
            Route::patch('/{id}/status', [CallScheduleApiController::class, 'updateStatus']);
            Route::post('/{id}/send-email', [CallScheduleApiController::class, 'sendEmailReminder']);
            Route::delete('/{id}', [CallScheduleApiController::class, 'destroy']);
        });

        // Public Contact Inquiries
        Route::prefix('contacts')->group(function () {
            Route::get('/', [ContactApiController::class, 'index']);
            Route::get('/{id}', [ContactApiController::class, 'show']);
            Route::post('/{id}/mark-replied', [ContactApiController::class, 'markReplied']);
            Route::delete('/{id}', [ContactApiController::class, 'destroy']);
        });

        // Team Users, Roles & Permissions (Admin RBAC)
        Route::prefix('users')->group(function () {
            Route::get('/', [TeamApiController::class, 'usersIndex']);
            Route::post('/', [TeamApiController::class, 'usersStore']);
            Route::put('/{id}', [TeamApiController::class, 'usersUpdate']);
            Route::patch('/{id}/toggle-active', [TeamApiController::class, 'usersToggleActive']);
            Route::delete('/{id}', [TeamApiController::class, 'usersDestroy']);
        });

        Route::prefix('roles')->group(function () {
            Route::get('/', [TeamApiController::class, 'rolesIndex']);
            Route::post('/', [TeamApiController::class, 'rolesStore']);
            Route::put('/{id}/permissions', [TeamApiController::class, 'rolesUpdatePermissions']);
            Route::delete('/{id}', [TeamApiController::class, 'rolesDestroy']);
        });

        // API Tokens & Content Overview
        Route::get('/api-tokens', [AdminHubApiController::class, 'tokensIndex']);
        Route::post('/api-tokens', [AdminHubApiController::class, 'tokensStore']);
        Route::delete('/api-tokens/{id}', [AdminHubApiController::class, 'tokensDestroy']);
        Route::get('/content/summary', [AdminHubApiController::class, 'contentSummary']);

    });

});

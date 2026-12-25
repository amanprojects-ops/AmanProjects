<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\SelfHostedWebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PushNotificationController extends Controller
{
    public function __construct(protected SelfHostedWebPushService $webPush) {}

    public function vapidKey(Request $request): JsonResponse
    {
        $publicKey = $this->webPush->getPublicKey();
        $tableReady = Schema::hasTable('push_subscriptions');
        $subscribedCount = $tableReady && $request->user()
            ? PushSubscription::where('user_id', $request->user()->id)->count()
            : 0;

        return response()->json([
            'ok'               => (bool) $publicKey && $tableReady,
            'table_ready'      => $tableReady,
            'public_key'       => $publicKey,
            'subscribed_count' => $subscribedCount,
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        if (!Schema::hasTable('push_subscriptions')) {
            return response()->json([
                'ok'      => false,
                'message' => 'Run php artisan migrate first to create push_subscriptions table.',
            ], 500);
        }

        $validated = $request->validate([
            'endpoint'              => 'required|url|max:2000',
            'keys.p256dh'           => 'required|string|max:512',
            'keys.auth'             => 'required|string|max:512',
            'contentEncoding'       => 'nullable|string|max:32',
        ]);

        $hash = hash('sha256', $validated['endpoint']);

        $sub = PushSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id'          => $request->user()->id,
                'endpoint'         => $validated['endpoint'],
                'public_key'       => $validated['keys']['p256dh'],
                'auth_token'       => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
                'user_agent'       => mb_substr((string) $request->userAgent(), 0, 255),
                'last_used_at'     => now(),
            ]
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Browser subscribed for self-hosted Web Push alerts!',
            'id'      => $sub->id,
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        if (!Schema::hasTable('push_subscriptions')) {
            return response()->json(['ok' => true]);
        }

        $endpoint = (string) $request->input('endpoint', '');
        if ($endpoint !== '') {
            PushSubscription::where('user_id', $request->user()->id)
                ->where('endpoint_hash', hash('sha256', $endpoint))
                ->delete();
        }

        return response()->json([
            'ok'      => true,
            'message' => 'Unsubscribed from Web Push alerts.',
        ]);
    }

    public function sendTest(Request $request): JsonResponse
    {
        $user = $request->user();
        $result = $this->webPush->sendToUser($user, [
            'title' => '🔔 Call Reminder Push Active',
            'body'  => 'Self-hosted Web Push notifications are working without any third-party API!',
            'url'   => route('admin.call-schedules.index'),
            'tag'   => 'test-push-' . time(),
        ]);

        $ok = ($result['sent'] ?? 0) > 0;
        return response()->json([
            'ok'     => $ok,
            'result' => $result,
            'message' => $ok
                ? "Test push sent to {$result['sent']} browser(s)!"
                : ($result['error'] ?? 'Could not deliver test push. Make sure Push Alerts are enabled first.'),
        ], $ok ? 200 : 422);
    }
}

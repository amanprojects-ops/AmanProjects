<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

class SelfHostedWebPushService
{
    private const KEY_FILE = 'vapid-keys.json';

    /**
     * Load VAPID keys from .env if configured, otherwise auto-generate & store locally
     * in private storage (zero third-party API dependency).
     */
    public function getVapidKeys(): ?array
    {
        $envPub = env('VAPID_PUBLIC_KEY');
        $envPriv = env('VAPID_PRIVATE_KEY');
        if (!empty($envPub) && !empty($envPriv)) {
            return [
                'publicKey'  => trim($envPub),
                'privateKey' => trim($envPriv),
            ];
        }

        $disk = Storage::disk('local');
        if ($disk->exists(self::KEY_FILE)) {
            $decoded = json_decode((string) $disk->get(self::KEY_FILE), true);
            if (!empty($decoded['publicKey']) && !empty($decoded['privateKey'])) {
                return $decoded;
            }
        }

        if (!class_exists(VAPID::class)) {
            return null;
        }

        try {
            $keys = VAPID::createVapidKeys();
            $disk->put(self::KEY_FILE, json_encode($keys, JSON_PRETTY_PRINT));
            return $keys;
        } catch (\Throwable $e) {
            // Fallback for Windows/XAMPP where OPENSSL_CONF isn't set in environment
            $fallbackKeys = $this->generateVapidKeysWithOpenSslFallback();
            if ($fallbackKeys) {
                $disk->put(self::KEY_FILE, json_encode($fallbackKeys, JSON_PRETTY_PRINT));
                return $fallbackKeys;
            }
            Log::warning('Failed to auto-generate VAPID keys: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Windows/XAMPP-safe P-256 VAPID keypair generator using local openssl.cnf.
     */
    private function generateVapidKeysWithOpenSslFallback(): ?array
    {
        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
            'C:/xampp/php/extras/ssl/openssl.cnf',
            'C:/xampp/apache/conf/openssl.cnf',
        ]);

        foreach ($candidates as $cfgPath) {
            if (!file_exists($cfgPath)) {
                continue;
            }
            $res = @openssl_pkey_new([
                'curve_name'       => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'config'           => $cfgPath,
            ]);
            if (!$res) {
                continue;
            }
            $details = openssl_pkey_get_details($res);
            if (empty($details['ec']['x']) || empty($details['ec']['y']) || empty($details['ec']['d'])) {
                continue;
            }

            $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
            $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
            $d = str_pad($details['ec']['d'], 32, "\0", STR_PAD_LEFT);

            $base64Url = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

            return [
                'publicKey'  => $base64Url("\x04" . $x . $y),
                'privateKey' => $base64Url($d),
            ];
        }

        return null;
    }

    public function getPublicKey(): ?string
    {
        $keys = $this->getVapidKeys();
        return $keys['publicKey'] ?? null;
    }

    private function buildSubject(): string
    {
        try {
            $email = Setting::get('local_business_email', 'admin@localhost');
        } catch (\Throwable $e) {
            $email = config('mail.from.address', 'admin@localhost');
        }
        return str_starts_with($email, 'mailto:') ? $email : 'mailto:' . ($email ?: 'admin@localhost');
    }

    /**
     * Send a self-hosted Web Push notification to all subscribed browsers of a user.
     */
    public function sendToUser(User $user, array $payload): array
    {
        if (!Schema::hasTable('push_subscriptions')) {
            return ['sent' => 0, 'failed' => 0, 'removed' => 0, 'error' => 'push_subscriptions table missing'];
        }

        $subs = PushSubscription::where('user_id', $user->id)->get();
        if ($subs->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'removed' => 0, 'error' => 'No active push subscriptions for user'];
        }

        return $this->dispatchToSubscriptions($subs, $payload);
    }

    /**
     * Dispatch payload to a collection of PushSubscription records.
     */
    public function dispatchToSubscriptions($subscriptions, array $payload): array
    {
        $keys = $this->getVapidKeys();
        if (!$keys || !class_exists(WebPush::class)) {
            return [
                'sent'    => 0,
                'failed'  => 0,
                'removed' => 0,
                'error'   => 'WebPush library or VAPID keys unavailable (run composer install).',
            ];
        }

        $auth = [
            'VAPID' => [
                'subject'    => $this->buildSubject(),
                'publicKey'  => $keys['publicKey'],
                'privateKey' => $keys['privateKey'],
            ],
        ];

        $webPush = new WebPush($auth);
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);

        $subByEndpoint = [];
        foreach ($subscriptions as $sub) {
            $subByEndpoint[$sub->endpoint] = $sub;
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint'        => $sub->endpoint,
                    'publicKey'       => $sub->public_key,
                    'authToken'       => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]),
                $jsonPayload
            );
        }

        $sent = 0;
        $failed = 0;
        $removed = 0;

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();
            $record = $subByEndpoint[$endpoint] ?? null;

            if ($report->isSuccess()) {
                $sent++;
                $record?->update(['last_used_at' => now()]);
            } else {
                $failed++;
                $statusCode = $report->getResponse()?->getStatusCode();
                if ($report->isSubscriptionExpired() || in_array($statusCode, [404, 410], true)) {
                    $record?->delete();
                    $removed++;
                } else {
                    Log::warning('WebPush delivery failed', [
                        'endpoint' => substr($endpoint, 0, 80),
                        'reason'   => $report->getReason(),
                    ]);
                }
            }
        }

        return compact('sent', 'failed', 'removed');
    }
}

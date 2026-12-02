<?php

namespace App\Services\Notifications\Channels;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Firebase Cloud Messaging (HTTP v1) web push to admin/staff browsers that
 * registered a token via the admin panel. Auth is done by signing a service
 * account JWT ourselves, so no extra composer package is needed.
 */
class FirebaseChannel implements NotificationChannel
{
    public function name(): string
    {
        return 'firebase';
    }

    public function isConfigured(): bool
    {
        return config('notifications.firebase.enabled')
            && filled(config('notifications.firebase.project_id'))
            && is_file($this->credentialsPath());
    }

    public function send(string $title, string $body, ?string $url = null): void
    {
        $devices = DeviceToken::query()
            ->whereHas('user', fn ($q) => $q->whereIn('role', ['admin', 'staff']))
            ->get();

        if ($devices->isEmpty()) {
            return;
        }

        $accessToken = $this->accessToken();
        $endpoint = sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', config('notifications.firebase.project_id'));

        foreach ($devices as $device) {
            $response = Http::timeout(10)->withToken($accessToken)->post($endpoint, [
                'message' => [
                    'token' => $device->token,
                    // Data-only message: the service worker builds the notification, so it renders once.
                    'data' => array_filter(['title' => $title, 'body' => $body, 'url' => $url]),
                ],
            ]);

            // Token no longer valid (browser data cleared / unsubscribed): forget it.
            if ($response->status() === 404 || ($response->status() === 400 && str_contains($response->body(), 'INVALID_ARGUMENT') && str_contains($response->body(), 'token'))) {
                $device->delete();

                continue;
            }

            $response->throw();
        }
    }

    private function credentialsPath(): string
    {
        $path = (string) config('notifications.firebase.credentials');

        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path) ? $path : base_path($path);
    }

    private function accessToken(): string
    {
        return Cache::remember('fcm_access_token', 3000, function () {
            $creds = json_decode((string) file_get_contents($this->credentialsPath()), true);
            if (! isset($creds['client_email'], $creds['private_key'])) {
                throw new RuntimeException('Invalid Firebase service account file.');
            }

            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $now = time();
            $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            if (! openssl_sign($unsigned, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Could not sign Firebase JWT.');
            }

            return Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$b64($signature),
            ])->throw()->json('access_token');
        });
    }
}

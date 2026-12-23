<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NotificationController extends Controller
{
    public function send(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:1000'],
            'data' => ['nullable', 'array'],
            'send_to_all' => ['nullable', 'boolean'],
            'tokens' => ['nullable', 'array'],
            'tokens.*' => ['string', 'max:255'],
            'device_token_ids' => ['nullable', 'array'],
            'device_token_ids.*' => ['integer', 'exists:device_tokens,id'],
        ]);

        $sendToAll = filter_var($data['send_to_all'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $sendToAll && empty($data['tokens']) && empty($data['device_token_ids'])) {
            return response()->json([
                'message' => 'Provide tokens, device_token_ids, or send_to_all.',
            ], 422);
        }

        $tokens = $this->resolveTokens($data, $sendToAll);

        if (count($tokens) === 0) {
            return response()->json(['message' => 'No device tokens found.'], 422);
        }

        $projectId = config('services.fcm.project_id');
        $credentialsPath = config('services.fcm.credentials_path');
        if (empty($projectId) || empty($credentialsPath)) {
            return response()->json(['message' => 'FCM project_id or credentials_path is not configured.'], 500);
        }

        $accessToken = $this->getAccessToken($credentialsPath);
        $url = config('services.fcm.send_url')
            ?: 'https://fcm.googleapis.com/v1/projects/'.$projectId.'/messages:send';

        $summary = $this->sendToTokens($tokens, $data, $accessToken, $url);

        return response()->json($summary);
    }

    private function resolveTokens(array $data, bool $sendToAll): array
    {
        if ($sendToAll) {
            return DeviceToken::where('is_active', true)
                ->pluck('device_token')
                ->unique()
                ->values()
                ->all();
        }

        if (! empty($data['device_token_ids'])) {
            return DeviceToken::whereIn('id', $data['device_token_ids'])
                ->where('is_active', true)
                ->pluck('device_token')
                ->unique()
                ->values()
                ->all();
        }

        if (! empty($data['tokens'])) {
            $tokens = array_filter($data['tokens']);

            return array_values(array_unique($tokens));
        }

        return [];
    }

    private function sendToTokens(array $tokens, array $payload, string $accessToken, string $url): array
    {
        $summary = [
            'requested' => count($tokens),
            'success' => 0,
            'failure' => 0,
            'failed_requests' => [],
        ];

        foreach ($tokens as $token) {
            $body = [
                'message' => $this->buildFcmMessage($token, $payload),
            ];

            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->post($url, $body);

            if ($response->failed()) {
                $summary['failure'] += 1;
                $summary['failed_requests'][] = [
                    'token' => $token,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ];

                continue;
            }

            $summary['success'] += 1;
        }

        return $summary;
    }

    private function buildFcmMessage(string $token, array $payload): array
    {
        $message = [
            'token' => $token,
            'notification' => [
                'title' => $payload['title'],
                'body' => $payload['body'],
            ],
        ];

        if (! empty($payload['data'])) {
            $data = [];
            foreach ($payload['data'] as $key => $value) {
                $data[$key] = is_scalar($value) ? (string) $value : json_encode($value);
            }
            $message['data'] = $data;
        }

        return $message;
    }

    private function getAccessToken(string $credentialsPath): string
    {
        if (! is_file($credentialsPath)) {
            abort(500, 'FCM credentials file not found.');
        }

        $credentials = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/firebase.messaging'],
            $credentialsPath
        );

        $token = $credentials->fetchAuthToken();

        if (empty($token['access_token'])) {
            abort(500, 'Unable to fetch FCM access token.');
        }

        return $token['access_token'];
    }
}

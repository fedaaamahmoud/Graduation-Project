<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Helpers\ResponseHelper;
use App\Models\User;
use App\Models\Notification;

class FirebaseNotificationController extends Controller
{
    private function getAccessToken()
    {
        $path = storage_path('app/firebase.json');
        $credentials = json_decode(file_get_contents($path), true);

        $clientEmail = $credentials['client_email'];
        $privateKey = $credentials['private_key'];

        $now = time();

        $payload = [
            "iss" => $clientEmail,
            "scope" => "https://www.googleapis.com/auth/firebase.messaging",
            "aud" => "https://oauth2.googleapis.com/token",
            "iat" => $now,
            "exp" => $now + 3600
        ];

        $jwt = $this->generateJWT($payload, $privateKey);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://oauth2.googleapis.com/token");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
            "assertion" => $jwt
        ]));

        $response = json_decode(curl_exec($ch), true);

        return $response['access_token'];
    }

    private function generateJWT($payload, $privateKey)
    {
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];

        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($header)));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));

        $signature = '';
        openssl_sign($base64Header . "." . $base64Payload, $signature, $privateKey, 'SHA256');

        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }

    /* =========================
        SEND NOTIFICATION (CORE)
    ========================= */
    public function send(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'title' => 'required',
            'body'  => 'required',
        ]);

        $accessToken = $this->getAccessToken();

        $firebase = json_decode(file_get_contents(storage_path('app/firebase.json')), true);
        $projectId = $firebase['project_id'];

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $data = [
            "message" => [
                "token" => $request->token,
                "notification" => [
                    "title" => $request->title,
                    "body"  => $request->body
                ],
                "data" => [
                    "type" => $request->type ?? "general",
                    "user_id" => (string) ($request->user_id ?? '')
                ]
            ]
        ];

        $headers = [
            "Authorization: Bearer " . $accessToken,
            "Content-Type: application/json"
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $response = curl_exec($ch);
        $responseData = json_decode($response, true);

        if (isset($responseData['error'])) {
            return response()->json([
                'success' => false,
                'message' => 'Firebase error',
                'error'   => $responseData['error']
            ], 400);
        }

        //  تخزين في DB
        if ($request->user_id) {
            Notification::create([
                'user_id' => $request->user_id,
                'title'   => $request->title,
                'body'    => $request->body,
                'is_read' => false
            ]);
        }

        return ResponseHelper::success(
            $responseData,
            'Notification sent successfully'
        );
    }

    /* =========================
        SEND TO USER
    ========================= */
    public function sendToUser($userId, $type = 'general')
    {
        $user = User::find($userId);

        if (!$user || !$user->fcm_token) {
            return response()->json([
                'success' => false,
                'message' => 'User not found or no device token'
            ]);
        }

        $title = match($type) {
            'nutrition' => 'Meal Time ',
            'water' => 'Drink Water ',
            'sleep' => 'Sleep Time ',
            'workout' => 'Workout Done ',
            default => 'Hello'
        };

        $body = match($type) {
            'nutrition' => 'Time for your meal!',
            'water' => 'Don’t forget to drink water',
            'sleep' => 'Get enough sleep for better health',
            'workout' => 'Great job!',
            default => 'دي نوتيفيكيشن مخصوص ليك'
        };

        $request = new Request([
            'token'   => $user->fcm_token,
            'title'   => $title,
            'body'    => $body,
            'type'    => $type,
            'user_id' => $user->id
        ]);

        return $this->send($request);
    }

    /* =========================
        CUSTOM (COACH)
    ========================= */
    public function sendCustomNotification($userId, $title, $body)
    {
    $user = User::find($userId);

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found or no device token'
        ]);
    }
    //  خزني دايماً في DB
    Notification::create([
        'user_id' => $user->id,
        'title'   => $title,
        'body'    => $body,
        'is_read' => false
    ]);
    //  ابعتي push بس لو فيه token
    if ($user->fcm_token) {
        $request = new Request([
            'token'   => $user->fcm_token,
            'title'   => $title,
            'body'    => $body,
            'type'    => 'coach',
            'user_id' => $user->id
        ]);

        return $this->send($request);
    }

    return ResponseHelper::success(null, 'Notification saved (no push sent)');
   }

    /* =========================
        ONE ENDPOINT (Flutter)
    ========================= */
    public function getNotifications(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->get();

        //  mark as read من نفس endpoint
        if ($request->has('mark_as_read')) {
            Notification::where('user_id', $user->id)
                ->update(['is_read' => true]);
        }

        return response()->json([
            'status' => true,
            'data' => [
                'notifications' => $notifications,
                'unread_count' => $notifications->where('is_read', false)->count(),
            ]
        ]);
    }
}
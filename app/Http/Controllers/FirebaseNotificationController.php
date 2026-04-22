<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;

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

    public function send(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'title' => 'required',
            'body'  => 'required',
        ]);

        $accessToken = $this->getAccessToken();

        $projectId = json_decode(file_get_contents(storage_path('app/firebase.json')), true)['project_id'];

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $data = [
            "message" => [
                "token" => $request->token,
                "notification" => [
                    "title" => $request->title,
                    "body"  => $request->body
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

        return ResponseHelper::success(
            json_decode($response, true),
            'Notification sent successfully'
        );
    }
}
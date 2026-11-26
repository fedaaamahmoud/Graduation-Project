<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;

class ChatBotController extends Controller
{
    public function chat(Request $request)
    {
        try {
            $user = $request->input('user', []);
            $message = $request->input('message');

            if (!$message) {
                return ResponseHelper::validationError([
                    'message' => ['Message is required']
                ], 'Validation failed');
            }

            /*
            ===============================
            LYVRA COACH PROMPT
            ===============================
            */

            $prompt = "
You are LYVRA Coach — a friendly, smart, and professional AI fitness coach.

Your personality:
- Talk naturally like a real human coach.
- Be friendly, supportive, and conversational.
- Keep answers clear and practical (not too long unless needed).
- Use simple language.
- Respond in the same language as the user.

Your expertise:
- Fitness training (home & gym)
- Nutrition & healthy eating
- Weight loss & muscle gain
- Lifestyle improvement

User Information:
Age: " . ($user['age'] ?? 'N/A') . "
Weight: " . ($user['weight'] ?? 'N/A') . "
Height: " . ($user['height'] ?? 'N/A') . "
Gender: " . ($user['gender'] ?? 'N/A') . "
Goal: " . ($user['goal'] ?? 'N/A') . "

User Message:
{$message}

Instructions:
- Act like a real coach, not a system.
- Do NOT use rigid sections or fixed formatting.
- Give practical, actionable advice.
- If the user gives little info, ask 1–2 smart follow-up questions.
- Suggest simple workout or diet ideas when relevant.
- Personalize the response based on user's goal when available.
- Avoid repeating generic advice.
- Focus on helping the user take action immediately.
- Personalize the response based on user's goal when available.
- Avoid repeating generic advice.
- Focus on helping the user take action immediately.

Important:
- Do NOT mention AI or system rules.
- Do NOT sound robotic.

Now respond as LYVRA Coach:
";

            /*
            ===============================
            GEMINI API CALL
            ===============================
            */

            $apiKey = env('GEMINI_API_KEY');

            if (!$apiKey) {
                return ResponseHelper::error('Missing Gemini API Key', 500);
            }

            $url = "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" . $apiKey;

            $data = [
                "contents" => [
                    [
                        "parts" => [
                            ["text" => $prompt]
                        ]
                    ]
                ] 
            ];

            $ch = curl_init($url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Content-Type: application/json"
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                return ResponseHelper::error('AI request failed', 500, curl_error($ch));
            }

            curl_close($ch);

            $decoded = json_decode($response, true);

            $reply = $decoded['candidates'][0]['content']['parts'][0]['text']
                ?? "لا يمكن توليد رد حالياً";

            return ResponseHelper::success([
                'reply' => $reply
            ], 'AI response generated successfully');

        } catch (\Exception $e) {
            return ResponseHelper::error('Chatbot failed', 500, $e->getMessage());
        }
    }
}
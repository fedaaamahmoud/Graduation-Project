<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiPlanService
{
    private const BASE_URL = 'https://lyvramodel-production.up.railway.app';
    private const TIMEOUT = 15;

    /* =========================
        FULL PLAN
    ========================= */
    public function generatePlan(User $user): array
    {
        return $this->post('/generate-plan', $this->buildPayload($user)); 
}

    /* =========================
        CORE REQUEST
    ========================= */
    private function post(string $endpoint, array $payload): array
    {
    Log::info('AI Request', [
        'url' => self::BASE_URL . $endpoint,
        'payload' => $payload
    ]);

    $response = Http::timeout(self::TIMEOUT)
        ->retry(2, 100)
        ->post(self::BASE_URL . $endpoint, $payload);

    if (!$response->successful()) {
        Log::error('AI Error', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        throw new \Exception('AI service failed');
    }

    $data = $response->json();
    return $data['data'] ?? $data;
    }

    /* =========================
        BUILD PAYLOAD
    ========================= */
    private function buildPayload(User $user): array
   {
    return [
        'weight' => (float) ($user->weight ?? 70),
        'height' => (float) ($user->height ?? 170),
        'age' => (int) ($user->age ?? 25),

        'goal' => $this->normalizeGoal($user->goal ?? 'Keep Fit'),
        'gender' => $user->gender ?? 'male',

        'num_day_workout' => is_string($user->workout_frequency)
        ? $user->workout_frequency
        :'3-4 Times a week',

        'activity_level' => $user->activity_level ?? 'Moderately active',

        'fav_food' => $user->eating_pattern ?? 'protein',
        'snacks' => $user->snacks ?? false,
    ];
   }

    /* =========================
        NORMALIZE GOAL
    ========================= */
    private function normalizeGoal(?string $goal): string
    {
        $goal = strtolower(trim($goal ?? ''));

        return match (true) {
            str_contains($goal, 'build'),
            str_contains($goal, 'muscle') => 'Build Muscle',

            str_contains($goal, 'lose'),
            str_contains($goal, 'weight') => 'Lose Weight',

            default => 'Keep Fit',
        };
    }
}
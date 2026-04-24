<?php

namespace App\Http\Controllers;

use App\Models\UserPlan;
use App\Services\AiPlanService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Helpers\ResponseHelper;
use App\Events\MealReminder;


class PlanController extends Controller
{
    /* =========================
        GENERATE FULL PLAN (AI)
    ========================= */
    public function generatePlan(AiPlanService $aiService)
   {
    try {
        $user = Auth::user();

        if (!$user) {
            return ResponseHelper::unauthorized('User not authenticated');
        }
        if (!$user->workout_frequency || !$user->goal || !$user->activity_level) {
            return ResponseHelper::error('Please complete onboarding first');
        }

        //  Generate from AI
        $planData = $aiService->generatePlan($user);

        //  امسحي القديم علشان نضمن بلان جديدة
        /** @var \App\Models\User $user */
        UserPlan::where('user_id', $user->id)->delete();

        //  خزني البلان الجديدة
        $plan = UserPlan::create([
            'user_id' => $user->id,
            'workout_split' => $planData['workout']['workout_day_name'] ?? '',
            'breakfast' => $planData['nutrition']['breakfast'] ?? [],
            'lunch' => $planData['nutrition']['lunch'] ?? [],
            'dinner' => $planData['nutrition']['dinner'] ?? [],
            'snack' => $planData['nutrition']['snack'] ?? null,
            'coach_motivation' => $planData['coach_motivation'] ?? '',
            'full_response' => $planData,
        ]);
        //  خزنيها في users (اختياري)
        $user->update([
            'generated_plan' => json_encode($planData)
        ]);

        //  Notification الكوتش
        app(\App\Http\Controllers\FirebaseNotificationController::class)
            ->sendCustomNotification(
                $user->id,
                'Your Coach ',
                $planData['coach_motivation'] ?? 'Stay consistent and keep going!'
            );

        return ResponseHelper::created([
            'workout' => $planData['workout'] ?? [],
            'nutrition' => $planData['nutrition'] ?? [],
            'coach_motivation' => $planData['coach_motivation'] ?? ''
        ]);

    } catch (\Exception $e) {
        Log::error('Generate plan error', ['error' => $e->getMessage()]);
        return ResponseHelper::error($e->getMessage(), 500);
    }
   }

    /* =========================
        WORKOUT PLAN (JSON BASED)
    ========================= */
    public function workoutPlan()
    {
        try {

            $user = Auth::user();

            if (!$user) {
                return ResponseHelper::unauthorized('User not authenticated');
            }

            $plan = UserPlan::where('user_id', $user->id)->latest()->first();

            if (!$plan) {
                return ResponseHelper::notFound('No plan found');
            }

            $key = $this->mapWorkoutToPlan(
                $plan->workout_split,
                $user->workout_frequency
            );

            $plans = $this->getWorkoutPlans();

            $selectedPlan = $plans[$key] ?? $plans['full-body'];

            return ResponseHelper::success([
                'plan_name' => $plan->workout_split,
                'days' => $selectedPlan['days'] ?? []
            ]);

        } catch (\Exception $e) {
            return ResponseHelper::error($e->getMessage(), 500);
        }
    }

    /* =========================
        NUTRITION
    ========================= */
    public function nutritionPlan()
    {
        try {

            $user = Auth::user();

            if (!$user) {
                return ResponseHelper::unauthorized('User not authenticated');
            }

            $plan = UserPlan::where('user_id', $user->id)->latest()->first();

            if (!$plan) {
                return ResponseHelper::notFound('No plan found');
            }

            return ResponseHelper::success([
                'breakfast' => $plan->breakfast,
                'lunch' => $plan->lunch,
                'dinner' => $plan->dinner,
                'snack' => $plan->snack,
            ]);

        } catch (\Exception $e) {
            return ResponseHelper::error($e->getMessage(), 500);
        }
    }

    public function myPlan()
   {
    try {
        $user = Auth::user();

        if (!$user) {
            return ResponseHelper::unauthorized('User not authenticated');
        }
        // نجيب آخر بلان اتعملت
        $plan = UserPlan::where('user_id', $user->id)
            ->latest()
            ->first();

        if (!$plan) {
            return ResponseHelper::notFound('No plan found, please generate one first');
        }
        return ResponseHelper::success([
            'workout' => [
                'workout_day_name' => $plan->workout_split
            ],
            'nutrition' => [
                'breakfast' => $plan->breakfast,
                'lunch' => $plan->lunch,
                'dinner' => $plan->dinner,
                'snack' => $plan->snack,
            ],
            'coach_motivation' => $plan->coach_motivation,
        ]);

    } catch (\Exception $e) {
        Log::error('My plan error', ['error' => $e->getMessage()]);
        return ResponseHelper::error($e->getMessage(), 500);
    }
    }

    /* =========================
        MAP LOGIC (IMPORTANT FIX)
    ========================= */
    private function mapWorkoutToPlan($split, $frequency)
    {
        $split = strtolower($split ?? '');
        $frequency = strtolower($frequency ?? '');

        // 1-2 days
        if (str_contains($frequency, '1-2')) {
            return 'full-body';
        }

        // 2-3 days
        if (str_contains($frequency, '2-3')) {
            return str_contains($split, 'upper') ? 'upper-lower' : 'bro-split';
        }

        // 4-5 days
        if (str_contains($frequency, '4-5')) {
            return 'ppl';
        }

        return 'full-body';
    }

    /* =========================
        LOAD PLANS
    ========================= */
    private function getWorkoutPlans()
    {
        return [
            'arnold' => $this->loadPlan('arnold-split.json'),
            'bro-split' => $this->loadPlan('bro-split.json'),
            'ppl' => $this->loadPlan('ppl.json'),
            'upper-lower' => $this->loadPlan('upper-lower.json'),
            'full-body' => $this->loadPlan('full-body.json'),
        ];
    }

    private function loadPlan($fileName)
    {
        $path = storage_path("app/exercises/{$fileName}");

        if (!file_exists($path)) {
            return ['days' => []];
        }

        return json_decode(file_get_contents($path), true);
    }

    public function sendMealReminder()
    {
    $user = Auth::user();

    if (!$user) {
        return ResponseHelper::unauthorized('User not authenticated');
    }

    app(FirebaseNotificationController::class)
        ->sendToUser($user->id, 'nutrition');

    return ResponseHelper::success(null, 'Meal reminder sent');
   }

   public function testNotification($type)
   {
    $user = Auth::user();

    if (!$user) {
        return ResponseHelper::unauthorized('User not authenticated');
    }

    app(FirebaseNotificationController::class)
        ->sendToUser($user->id, $type);

    return ResponseHelper::success(null, "Notification sent: $type");
   }
}
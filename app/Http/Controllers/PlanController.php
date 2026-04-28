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

        // Generate from AI
        $planData = $aiService->generatePlan($user);

        // امسحي القديم
        UserPlan::where('user_id', $user->id)->delete();

        // خزني الجديد ( من AI مباشرة)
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

       /** @var \App\Models\User $user */
        $user->update([
            'generated_plan' => json_encode($planData)
        ]);

        // Notification
        app(\App\Http\Controllers\FirebaseNotificationController::class)
            ->sendCustomNotification(
                $user->id,
                'LYVRA Coach 💬',
                $planData['coach_motivation'] ?? 'Stay consistent 💪'
            );

        //  رجّعي نفس كلام الـ AI للفلاتر
        return ResponseHelper::created([
            'workout' => [
                'workout_day_name' => $planData['workout']['workout_day_name'] ?? ''
            ],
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

        //  بدل map
        $key = strtolower($plan->workout_split);

        //  نحول الاسم لـ key
        $key = match (true) {
            str_contains($key, 'upper') => 'upper-lower',
            str_contains($key, 'ppl') => 'ppl',
            str_contains($key, 'bro') => 'bro-split',
            str_contains($key, 'arnold') => 'arnold',
            default => 'full-body',
        };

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

    private function mapWorkoutToPlan($split, $workout_frequency)
   {
    $split = strtolower($split ?? '');
    $workout_frequency = strtolower($workout_frequency ?? '');

    //  نمسك الرقم بس
    if (str_contains($workout_frequency, '1-2')) {
        return 'full-body';
    }
    if (str_contains($workout_frequency, '3-4')) {
        return str_contains($split, 'upper') ? 'upper-lower' : 'bro-split';
    }
    if (str_contains($workout_frequency, '4-5')) {
        return 'ppl';
    }
    if (str_contains($workout_frequency, 'every')) {
        return 'arnold';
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

    //  خزني في DB (ده المهم)
    \App\Models\Notification::create([
        'user_id' => $user->id,
        'title' => 'LYVRA 🍽️ Meal Time',
        'body'  => 'It’s time to fuel your body! Stay consistent with your nutrition 💪',
        'is_read' => false
    ]);

    //  ابعتي push لو فيه token (اختياري)
    if ($user->fcm_token) {
        app(\App\Http\Controllers\FirebaseNotificationController::class)
            ->sendToUser($user->id, 'nutrition');
    }

    return ResponseHelper::success(null, 'Meal reminder sent');
   }

   public function sendWaterReminder()
  {
    $user = Auth::user();

    if (!$user) {
        return ResponseHelper::unauthorized('User not authenticated');
    }

    //  تخزين في DB
    \App\Models\Notification::create([
        'user_id' => $user->id,
        'title' => 'LYVRA 💧 Stay Hydrated',
        'body'  => 'Don’t forget to drink water and keep your body fresh 💙',
        'is_read' => false
    ]);

    //  Push Notification (اختياري)
    if ($user->fcm_token) {
        app(\App\Http\Controllers\FirebaseNotificationController::class)
            ->sendToUser($user->id, 'water');
    }

    return ResponseHelper::success(null, 'Water reminder sent');
   }

   public function sendSleepReminder()
   {
    $user = Auth::user();

    if (!$user) {
        return ResponseHelper::unauthorized('User not authenticated');
    }

    //  تخزين في DB
    \App\Models\Notification::create([
        'user_id' => $user->id,
        'title' => 'LYVRA 😴 Sleep Time',
        'body'  => 'Rest well today so you can come back stronger tomorrow 💪',
        'is_read' => false
    ]);

    //  Push Notification (اختياري)
    if ($user->fcm_token) {
        app(\App\Http\Controllers\FirebaseNotificationController::class)
            ->sendToUser($user->id, 'sleep');
    }

    return ResponseHelper::success(null, 'Sleep reminder sent');
    }
}
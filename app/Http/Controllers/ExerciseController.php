<?php

namespace App\Http\Controllers;

use App\Services\ExerciseService;
use Illuminate\Http\JsonResponse;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\FirebaseNotificationController;

class ExerciseController extends Controller
{
    protected ExerciseService $exerciseService;

    public function __construct(ExerciseService $exerciseService)
    {
        $this->exerciseService = $exerciseService;
    }

    /**
     * GET /api/categories
     */
    public function getCategories(): JsonResponse
    {
        $categories = $this->exerciseService->getAllCategories();

        return ResponseHelper::success($categories);
    }

    /**
     * GET /api/categories/{plan_name}
     */
    public function getCategory(string $planName): JsonResponse
    {
        $category = $this->exerciseService->getCategory($planName);

        if (!$category) {
            return ResponseHelper::notFound('Workout plan not found');
        }

        return ResponseHelper::success($category);
    }

    /**
     * GET /api/categories/{plan_name}/exercises
     */
    public function getAllExercises(string $planName): JsonResponse
    {
        $exercises = $this->exerciseService->getAllExercises($planName);

        if (!$exercises) {
            return ResponseHelper::notFound('No exercises found');
        }

        return ResponseHelper::success($exercises);
    }

    /**
     * GET /api/categories/{plan_name}/exercises/{id}
     */
    public function getExercise(string $planName, int $exerciseId): JsonResponse
    {
        $exercise = $this->exerciseService->getExercise($planName, $exerciseId);

        if (!$exercise) {
            return ResponseHelper::notFound('Exercise not found');
        }

        return ResponseHelper::success($exercise);
    }

    /**
     * POST /api/complete-exercise/{id}
     */
    public function completeExercise($id)
    {
    try {
        $user = Auth::user();

        if (!$user) {
            return ResponseHelper::unauthorized('User not authenticated');
        }

        //  check لو فيه نوتيفيكيشن اتبعت قريب (مثلاً آخر دقيقة)
        $exists = \App\Models\Notification::where('user_id', $user->id)
            ->where('title', 'LYVRA 💪 Workout Done!')
            ->where('created_at', '>=', now()->subMinute())
            ->exists();

        if (!$exists) {
            \App\Models\Notification::create([
                'user_id' => $user->id,
                'title' => 'LYVRA 💪 Workout Done!',
                'body'  => 'Great job! Keep pushing, you’re getting stronger every day 🔥',
                'is_read' => false
            ]);
        }

        if ($user->fcm_token) {
            app(\App\Http\Controllers\FirebaseNotificationController::class)
                ->sendToUser($user->id, 'workout');
        }

        return ResponseHelper::success(null, 'Exercise completed & notification saved');

    } catch (\Exception $e) {
        return ResponseHelper::error($e->getMessage(), 500);
    }
   }
    
}
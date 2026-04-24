<?php

namespace App\Http\Controllers;

use App\Services\ExerciseService;
use Illuminate\Http\JsonResponse;
use App\Helpers\ResponseHelper;
use App\Events\WorkoutCompleted;
use Illuminate\Support\Facades\Auth;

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

    public function completeExercise($id)
    {
    $user = Auth::user();

    if (!$user) {
        return ResponseHelper::unauthorized('User not authenticated');
    }

    //  ابعتي notification مباشرة
    app(FirebaseNotificationController::class)
        ->sendToUser($user->id, 'workout');

    return ResponseHelper::success(null, 'Exercise completed');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\UserPlan;
use App\Services\AiPlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Helpers\ResponseHelper;

class OnboardingController extends Controller
{
    // ================= General Onboarding =================
    public function general(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return ResponseHelper::unauthorized('User not authenticated');
            }

            $validated = $request->validate([
                'gender' => 'required|in:male,female,other',
                'age'    => 'required|integer|min:10|max:100',
                'height' => 'required|numeric|min:100|max:250',
                'weight' => 'required|numeric|min:30|max:300',
            ]);

            Log::info('Onboarding General - Incoming data', [
                'user_id' => $user->id,
                'data'    => $validated
            ]);

            /** @var \App\Models\User $user */
            $user->update([
                'gender' => $validated['gender'],
                'age'    => $validated['age'],
                'height' => $validated['height'],
                'weight' => $validated['weight'],
            ]);

            /** @var \App\Models\User $user */
            $user->update(['onboarding_completed' => true]);

            Log::info('Onboarding General completed successfully', ['user_id' => $user->id]);

            return ResponseHelper::success([
                'id'       => $user->id,
                'fullName' => $user->full_name,
                'gender'   => $user->gender,
                'age'      => $user->age,
                'height'   => $user->height,
                'weight'   => $user->weight,
            ], 'General onboarding completed successfully');

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Onboarding General Validation Failed', $e->errors());

            return ResponseHelper::validationError($e->errors(), 'Validation failed');

        } catch (\Exception $e) {
            Log::error('Onboarding General Error', [
                'user_id' => Auth::id(),
                'error'   => $e->getMessage()
            ]);

            return ResponseHelper::error(
                'An error occurred during onboarding',
                500,
                config('app.debug') ? $e->getMessage() : null
            );
        }
    }

    // ================= Fitness Onboarding =================
    public function fitness(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return ResponseHelper::unauthorized('User not authenticated');
            }

            $validated = $request->validate([
                'goal' => [
                    'required',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        'Lose Weight',
                        'Build Muscle',
                        'Keep Fit',
                    ]),
                ],
                'focus_area' => 'required|string|max:100',

                'activity_level' => [
                    'required',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        'sedentary',
                        'slightly active',
                        'moderately active',
                        'very active',
                    ]),
                ],

                'num_day_workout' => [
                    'required',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        '1-2 Times a week',
                        '3-4 Times a week',
                        '4-5 Times a week',
                        'Every day',
                    ]),
                ],

                'injuries' => 'nullable|string|max:500',

                'body_shape' => [
                    'required',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        'muscular',
                        'medium',
                        'flobby',
                        'skinny',
                    ]),
                ],
            ]);

            /** @var \App\Models\User $user */
            $user->update([
            ...$validated,
            'workout_frequency' => $validated['num_day_workout'],
        ]);

            Log::info('Onboarding Fitness completed', [
                'user_id'    => $user->id,
                'body_shape' => $validated['body_shape']
            ]);

            return ResponseHelper::success(null, 'Fitness onboarding completed successfully');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseHelper::validationError($e->errors(), 'Validation failed');

        } catch (\Exception $e) {
            Log::error('Fitness Onboarding Error: ' . $e->getMessage());

            return ResponseHelper::error(
                'An error occurred during fitness onboarding',
                500,
                config('app.debug') ? $e->getMessage() : null
            );
        }
    }

    // ================= Nutrition Onboarding =================
    public function nutrition(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return ResponseHelper::unauthorized('User not authenticated');
            }

            $validated = $request->validate([
                'meals_per_day'     => 'required|integer|min:1|max:10',
                'eating_pattern'    => 'required|string|max:100',
                'water_intake'      => 'required|integer|min:1|max:10',
                'snacks'            => 'nullable|string|in:true,false',
                'largest_meal_time' => 'required|string|max:100',
                'skips_meals'       => 'required|in:yes,no,sometimes',
                'fav_food'          => 'nullable|string|max:500',
            ]);

            /** @var \App\Models\User $user */
            $user->update($validated);
            /** @var \App\Models\User $user */
            $user->update(['profile_completed' => true]);

            Log::info('Onboarding Nutrition completed', ['user_id' => $user->id]);

            return ResponseHelper::success(null, 'Nutrition onboarding completed successfully');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseHelper::validationError($e->errors(), 'Validation failed');

        } catch (\Exception $e) {
            Log::error('Nutrition Onboarding Error: ' . $e->getMessage());

            return ResponseHelper::error(
                'An error occurred during nutrition onboarding',
                500,
                config('app.debug') ? $e->getMessage() : null
            );
        }
    }
}
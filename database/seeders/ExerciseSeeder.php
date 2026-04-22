<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Exercise;

class ExerciseSeeder extends Seeder
{
    public function run(): void
    {
        Exercise::insert([
            // =========================
            // UPPER BODY
            // =========================
            [
                'name' => 'Push Ups',
                'category' => 'upper-lower',
                'description' => 'Basic upper body pushing exercise',
                'sets' => 3,
                'repetitions' => 12,
                'duration' => null,
                'instructions' => 'Keep body straight and lower chest to floor',
                'image_url' => null,
                'video_url' => null,
            ],
            [
                'name' => 'Pull Ups',
                'category' => 'upper-lower',
                'description' => 'Upper back pulling exercise',
                'sets' => 3,
                'repetitions' => 8,
                'duration' => null,
                'instructions' => 'Pull body until chin above bar',
                'image_url' => null,
                'video_url' => null,
            ],
            [
                'name' => 'Shoulder Press',
                'category' => 'upper-lower',
                'description' => 'Shoulder strength exercise',
                'sets' => 3,
                'repetitions' => 10,
                'duration' => null,
                'instructions' => 'Push dumbbells overhead',
                'image_url' => null,
                'video_url' => null,
            ],

            // =========================
            // LOWER BODY
            // =========================
            [
                'name' => 'Squats',
                'category' => 'lower-body',
                'description' => 'Basic leg exercise',
                'sets' => 4,
                'repetitions' => 15,
                'duration' => null,
                'instructions' => 'Keep back straight and go low',
                'image_url' => null,
                'video_url' => null,
            ],
            [
                'name' => 'Lunges',
                'category' => 'lower-body',
                'description' => 'Leg and glutes exercise',
                'sets' => 3,
                'repetitions' => 12,
                'duration' => null,
                'instructions' => 'Step forward and lower knee',
                'image_url' => null,
                'video_url' => null,
            ],

            // =========================
            // PUSH PULL LEGS (PPL)
            // =========================
            [
                'name' => 'Bench Press',
                'category' => 'ppl',
                'description' => 'Chest pushing exercise',
                'sets' => 4,
                'repetitions' => 10,
                'duration' => null,
                'instructions' => 'Lower bar to chest and push up',
                'image_url' => null,
                'video_url' => null,
            ],
            [
                'name' => 'Barbell Row',
                'category' => 'ppl',
                'description' => 'Back pulling exercise',
                'sets' => 4,
                'repetitions' => 10,
                'duration' => null,
                'instructions' => 'Pull bar to abdomen',
                'image_url' => null,
                'video_url' => null,
            ],

            // =========================
            // FULL BODY
            // =========================
            [
                'name' => 'Burpees',
                'category' => 'full-body',
                'description' => 'Full body cardio exercise',
                'sets' => 3,
                'repetitions' => 15,
                'duration' => null,
                'instructions' => 'Jump, squat, push-up in one movement',
                'image_url' => null,
                'video_url' => null,
            ],
        ]);
    }
}
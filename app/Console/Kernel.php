<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Models\User;
use App\Http\Controllers\FirebaseNotificationController;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        /* =========================
           WATER - كل ساعة
        ========================= */
        $schedule->call(function () {
            $users = User::whereNotNull('fcm_token')->get();

            foreach ($users as $user) {
                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'title'   => 'Drink Water ',
                    'body'    => 'Stay hydrated!',
                    'is_read' => false
                ]);

                app(FirebaseNotificationController::class)
                    ->sendToUser($user->id, 'water');
            }
        })->hourly()->timezone('Africa/Cairo');

        /* =========================
           MEAL - 9 AM
        ========================= */
        $schedule->call(function () {
            $users = User::all();

            foreach ($users as $user) {
                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'title'   => 'Meal Time ',
                    'body'    => 'Time for your meal!',
                    'is_read' => false
                ]);

                if ($user->fcm_token) {
                    app(FirebaseNotificationController::class)
                        ->sendToUser($user->id, 'nutrition');
                }
            }
        })->dailyAt('09:00')->timezone('Africa/Cairo');

        /* =========================
           SLEEP - 11 PM
        ========================= */
        $schedule->call(function () {
            $users = User::all();

            foreach ($users as $user) {
                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'title'   => 'Sleep Time ',
                    'body'    => 'Time to sleep and recover',
                    'is_read' => false
                ]);

                if ($user->fcm_token) {
                    app(FirebaseNotificationController::class)
                        ->sendToUser($user->id, 'sleep');
                }
            }
        })->dailyAt('23:00')->timezone('Africa/Cairo');;
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
    }
}
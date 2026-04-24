<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\User;
use App\Http\Controllers\FirebaseNotificationController;

/*
|--------------------------------------------------------------------------
| Console Commands
|--------------------------------------------------------------------------
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


//  Meal Reminder Command
Artisan::command('meal:reminder', function () {

    $users = User::whereNotNull('fcm_token')->get();

    foreach ($users as $user) {
        app(FirebaseNotificationController::class)
            ->sendToUser($user->id, 'nutrition');
    }

    $this->info('Meal reminders sent successfully!');
})->purpose('Send meal reminders to all users');

//  Water Reminder
Artisan::command('water:reminder', function () {

    $users = User::whereNotNull('fcm_token')->get();

    foreach ($users as $user) {
        app(FirebaseNotificationController::class)
            ->sendToUser($user->id, 'water');
    }

    $this->info('Water reminders sent successfully!');
})->purpose('Send water reminders');


//  Sleep Reminder
Artisan::command('sleep:reminder', function () {

    $users = User::whereNotNull('fcm_token')->get();

    foreach ($users as $user) {
        app(FirebaseNotificationController::class)
            ->sendToUser($user->id, 'sleep');
    }

    $this->info('Sleep reminders sent successfully!');
})->purpose('Send sleep reminders');




/*
|--------------------------------------------------------------------------
| Schedule
|--------------------------------------------------------------------------
*/

//  كل يوم الساعة 2
Schedule::command('meal:reminder')->dailyAt('14:00');

//  كل ساعتين
Schedule::command('water:reminder')->everyTwoHours();

//  كل يوم الساعة 11 بالليل
Schedule::command('sleep:reminder')->dailyAt('23:00');
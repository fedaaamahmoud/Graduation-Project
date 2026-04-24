<?php

namespace App\Listeners;

use App\Events\WorkoutCompleted;
use App\Http\Controllers\FirebaseNotificationController;

class SendWorkoutNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(WorkoutCompleted $event)
    {
    $user = $event->user;
    app(FirebaseNotificationController::class)->sendToUser($user->id, 'workout');
    }
}

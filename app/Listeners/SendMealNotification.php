<?php

namespace App\Listeners;

use App\Events\MealReminder;
use App\Http\Controllers\FirebaseNotificationController;

class SendMealNotification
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
    public function handle(MealReminder $event): void
    {
        $user = $event->user;
        app(FirebaseNotificationController::class)->sendToUser($user->id, 'nutrition');
    }
}

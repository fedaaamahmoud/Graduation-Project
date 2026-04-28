<?php

namespace App\Http\Controllers;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
{
    $user = Auth::user();

    if (!$user) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $notifications = Notification::where('user_id', $user->id)
        ->latest()
        ->get();

    return response()->json([
        'status' => true,
        'data' => $notifications
    ]);
}
}

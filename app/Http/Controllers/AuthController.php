<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Helpers\ResponseHelper;
use App\Models\Notification;

class AuthController extends Controller
{
    // ================= Register =================
    public function register(Request $request)
   {
    try {
        $request->validate([
            'email'     => 'required|email|unique:users,email',
            'password'  => 'required|min:6',
            'fullName'  => 'required|string|max:255',
            'gender'    => 'nullable|string|in:male,female,other',
            'age'       => 'nullable|integer|min:10|max:100',
        ]);

        $fullName = trim($request->fullName ?? 'Unnamed User');

        $userData = [
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'full_name'  => $fullName,
        ];

        if ($request->filled('gender')) {
            $userData['gender'] = $request->gender;
        }

        if ($request->filled('age')) {
            $userData['age'] = $request->age;
        }

        $user = User::create($userData);

        //  أهم إضافة (Notification)
        Notification::create([
            'user_id' => $user->id,
            'title'   => 'Welcome to LYVRA 🚀 ',
            'body'    => 'You’re now part of LYVRA! Let’s crush your goals together 💪🔥',
            'is_read' => false
        ]);

        //  optional push notification لو فيه token
        if ($user->fcm_token) {
            app(FirebaseNotificationController::class)
                ->sendCustomNotification(
                    $user->id,
                    'Welcome ',
                    'Welcome to the app! Let’s start your fitness journey '
                );
        }

        return ResponseHelper::created([
            'id'       => $user->id,
            'fullName' => $user->full_name,
            'email'    => $user->email,
            'gender'   => $user->gender ?? null,
            'age'      => $user->age ?? null,
        ], 'User created successfully');

    } catch (\Illuminate\Validation\ValidationException $e) {
        return ResponseHelper::validationError($e->errors());

    } catch (\Exception $e) {
        Log::error('Register Error: ' . $e->getMessage());

        return ResponseHelper::error(
            'An error occurred while creating the user',
            500,
            config('app.debug') ? $e->getMessage() : null
        );
    }
   }

    // ================= Login =================
    public function login(Request $request)
    {
    $credentials = $request->only('email', 'password');

    if (!$token = Auth::attempt($credentials)) {
        return ResponseHelper::unauthorized('Invalid email or password');
    }
    /** @var \App\Models\User $user */
    $user = Auth::user();

    //  حفظ الـ device token
    if ($request->filled('deviceToken')) {
    $user->fcm_token = $request->deviceToken;
    $user->save();
   }  
    return ResponseHelper::success([
        'accessToken'  => $token,
        'refreshToken' => JWTAuth::fromUser($user),
        'user'         => [
            'id'       => $user->id,
            'fullName' => $user->full_name,
            'email'    => $user->email,
            'gender'   => $user->gender ?? null,
            'age'      => $user->age ?? null,
        ]
    ], 'User logged in successfully');
   }

    // ================= Forgot Password =================
    public function forgotPassword(Request $request)
    {
        try {
            $request->validate(['email' => 'required|email|exists:users,email']);

            $user = User::where('email', $request->email)->firstOrFail();

            $otp = rand(100000, 999999);

            $user->update([
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10)
            ]);

            Log::info("OTP generated for {$user->email}: {$otp}");

            try {
                Mail::raw("Your OTP code is: {$otp}\n\nThis code will expire in 10 minutes.", function ($message) use ($user) {
                    $message->to($user->email)->subject('Password Reset OTP - LYVRA');
                });
            } catch (\Exception $e) {
                Log::error("Mail sending failed: " . $e->getMessage());
            }

            return ResponseHelper::success(null, 'OTP generated successfully');

        } catch (\Exception $e) {
            Log::error('Forgot Password Error: ' . $e->getMessage());

            return ResponseHelper::error(
                'An error occurred',
                500,
                config('app.debug') ? $e->getMessage() : null
            );
        }
    }

    // ================= Verify OTP =================
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|digits:6'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) return ResponseHelper::notFound('User not found');
        if ($user->otp != $request->otp) return ResponseHelper::error('Invalid OTP', 400);
        if (!$user->otp_expires_at || now()->gt($user->otp_expires_at)) {
            return ResponseHelper::error('OTP has expired', 400);
        }

        $user->update(['otp' => null, 'otp_expires_at' => null]);

        return ResponseHelper::success(null, 'OTP verified successfully');
    }

    // ================= Reset Password =================
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'        => 'required|email',
            'otp'          => 'required|digits:6',
            'new_password' => 'required|min:6'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) return ResponseHelper::notFound('User not found');

        if ($user->otp != $request->otp || !$user->otp_expires_at || now()->gt($user->otp_expires_at)) {
            return ResponseHelper::error('Invalid or expired OTP', 400);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
            'otp' => null,
            'otp_expires_at' => null
        ]);

        return ResponseHelper::success(null, 'Password reset successfully');
    }

    // ================= Refresh Token =================
    public function refreshToken()
    {
        try {
            $newToken = JWTAuth::refresh(JWTAuth::getToken());

            return ResponseHelper::success([
                'accessToken' => $newToken
            ]);

        } catch (\Exception $e) {
            return ResponseHelper::unauthorized('Invalid refresh token');
        }
    }

    // ================= Logout =================
    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());

            return ResponseHelper::success(null, 'User signed out successfully');

        } catch (\Exception $e) {
            return ResponseHelper::error('Logout failed', 400);
        }
    }
}
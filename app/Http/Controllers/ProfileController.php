<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Helpers\ResponseHelper;

class ProfileController extends Controller
{

    public function show()
    {
        $user = Auth::user();

        return ResponseHelper::success([
            'fullName' => $user->full_name,
            'email'    => $user->email,
            'phone'    => $user->phone,
            'bmi'      => $user->calculateBMI()
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'fullName' => 'required|string',
            'phone'    => 'nullable|string'
        ]);
        /** @var \App\Models\User $user */
        $user->update($request->only(['fullName', 'phone']));

        return ResponseHelper::success(null, 'Profile updated');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:6'
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return ResponseHelper::error('Wrong password', 400);
        }
        /** @var \App\Models\User $user */
        $user->update([
            'password' => bcrypt($request->new_password)
        ]);

        return ResponseHelper::success(null, 'Password changed successfully');
    }

    // ================= Get Profile (API) =================
    public function getProfile()
   {
    try {
        $user = Auth::user();

        if (!$user) {
            return ResponseHelper::unauthorized('User not authenticated');
        }

        return ResponseHelper::success([
            'id'                 => $user->id,
            'fullName'           => $user->full_name,
            'email'              => $user->email,
            'phone'              => $user->phone,
            'age'                => $user->age,
            'height'             => $user->height,
            'weight'             => $user->weight,
            'goal'               => $user->goal,
            'gender'             => $user->gender,
            'activity_level'     => $user->activity_level,
            'is_email_verified'  => $user->is_email_verified,

            //  الصورة
            'image' => $user->profile_image 
            ? asset('storage/' . $user->profile_image) 
            : asset('images/profile.jpg'),
           ]);

    } catch (\Exception $e) {
        return ResponseHelper::error($e->getMessage(), 500, 'ERROR');
    }
   }

    // ================= Update Profile (API) =================
    public function updateProfile(Request $request)
    {
    try {
        $user = Auth::user();

        if (!$user) {
            return ResponseHelper::unauthorized('User not authenticated');
        }

        $request->validate([
            'fullName'      => 'nullable|string|max:255',
            'phone'         => 'nullable|string|max:20',
            'age'           => 'nullable|integer|min:1|max:150',
            'height'        => 'nullable|numeric|min:50|max:300',
            'weight'        => 'nullable|numeric|min:20|max:500',
            'goal'          => 'nullable|string|max:100',
            'gender'        => 'nullable|string|in:Male,Female,Other',
            'activity_level'=> 'nullable|string|max:100',
            'image'         => 'nullable|image|mimes:jpg,jpeg,png|max:2048', 
        ]);

        $updateData = [];

        //  الاسم
        if ($request->filled('fullName')) {
            $updateData['full_name'] = $request->fullName;
        }

        // باقي الداتا
        $updateData += $request->only([
            'phone',
            'age',
            'height',
            'weight',
            'goal',
            'gender',
            'activity_level',
        ]);

        //  رفع الصورة
        if ($request->hasFile('image')) {

        // امسحي الصورة القديمة
        if($user->profile_image) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $path = $request->file('image')->store('profiles', 'public');
        $updateData['profile_image'] = $path;
        }
        /** @var \App\Models\User $user */
        $user->update($updateData);

        return ResponseHelper::success([
            'id'             => $user->id,
            'fullName'       => $user->full_name,
            'email'          => $user->email,
            'phone'          => $user->phone,
            'age'            => $user->age,
            'height'         => $user->height,
            'weight'         => $user->weight,
            'goal'           => $user->goal,
            'gender'         => $user->gender,
            'activity_level' => $user->activity_level,
            'image' => $user->profile_image
            ? asset('storage/' . $user->profile_image)
            : asset('images/profile.jpg'), 
        ], 'Profile updated successfully');

        }catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseHelper::validationError($e->errors(), 'Validation failed');

        }catch (\Exception $e) {
        return ResponseHelper::error($e->getMessage(), 500);
    }
   }

    // ================= Update Password (API) =================
    public function updatePassword(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return ResponseHelper::unauthorized('User not authenticated');
            }

            $request->validate([
                'current_password'          => 'required|string',
                'new_password'              => 'required|string|min:6',
                'new_password_confirmation' => 'required|string|same:new_password',
            ]);

            if (!Hash::check($request->current_password, $user->password)) {
                return ResponseHelper::error('Current password is incorrect', 400, 'INVALID_PASSWORD');
            }

            if ($request->current_password === $request->new_password) {
                return ResponseHelper::error(
                    'New password cannot be the same as current password',
                    400,
                    'SAME_PASSWORD'
                );
            }
            /** @var \App\Models\User $user */
            $user->update([
                'password' => Hash::make($request->new_password)
            ]);

            return ResponseHelper::success(null, 'Password updated successfully');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseHelper::validationError($e->errors(), 'Validation failed');

        } catch (\Exception $e) {
            return ResponseHelper::error($e->getMessage(), 500, 'ERROR');
        }
    }
}
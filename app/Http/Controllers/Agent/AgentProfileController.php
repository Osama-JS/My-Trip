<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;

class AgentProfileController extends Controller
{
     public function index()
    {
        $user = Auth::user();
        return view('frontend.agent.profile', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'phone'      => 'required|string|max:20|unique:users,phone,' . $user->id,
            'city'       => 'nullable|string|max:100',
            'address'    => 'nullable|string|max:255',
            'gender'     => 'nullable|in:male,female',
            'birth_date' => 'nullable|date|before:today',
        ]);

        $user->update([
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'phone'      => $request->phone,
            'city'       => $request->city,
            'address'    => $request->address,
            'gender'     => $request->gender,
            'date_of_birth' => $request->birth_date,
        ]);

        return back()->with('success', __('Profile updated successfully.'));
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user = Auth::user();

        // Delete old photo
        if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $path = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('photo'), 'profile-photos', 'public', 512, 82);

        $user->update(['profile_photo' => $path]);

        return back()->with('success', __('Profile photo updated successfully.'));
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password'  => 'required|string',
            'password'          => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => __('Current password is incorrect.')]);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', __('Password changed successfully.'));
    }
}

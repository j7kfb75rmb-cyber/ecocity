<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load('membership.team', 'volunteerApplication.direction');

        return view('profile.show', compact('user'));
    }

    public function update(UpdateProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $old = $user->only(['name', 'email', 'phone']);

        $user->update($request->validated());
        $audit->log('profile.update', $user, $old, $user->only(['name', 'email', 'phone']));

        return redirect()->route('profile.show')->with('status', 'Профиль обновлён.');
    }

    public function editPassword()
    {
        return view('profile.password');
    }

    public function updatePassword(ChangePasswordRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $new = $request->validated('password');

        $user->password = $new;
        $user->must_change_password = false;
        $user->save();

        // завершить все ДРУГИЕ сессии пользователя
        Auth::logoutOtherDevices($new);
        $audit->log('profile.password_changed', $user);

        return redirect()->route('profile.show')->with('status', 'Пароль изменён. Другие сессии завершены.');
    }
}
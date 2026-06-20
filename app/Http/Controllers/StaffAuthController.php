<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffAuthController extends Controller
{
    public function showLogin()
    {
        return view('staff.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');
        if (!Auth::attempt($credentials, $remember)) {
            AuditLog::record(null, 'LOGIN_FAILED', null, [
                'email' => $credentials['email'],
            ], $request->ip(), $request->userAgent());

            return back()
                ->withInput($request->except('password'))
                ->withErrors(['email' => 'Invalid credentials.']);
        }

        $request->session()->regenerate();

        $user = $request->user();
        if ($user === null || !$user->is_active || (!$user->isAdmin() && !$user->isStaff())) {
            AuditLog::record($user, 'LOGIN_BLOCKED', null, [
                'email' => $credentials['email'],
                'role' => $user?->role,
            ], $request->ip(), $request->userAgent());

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Your account cannot access the VISIORA console.']);
        }

        AuditLog::record($user, 'LOGIN_SUCCESS', null, [
            'role' => $user->role,
            'mfa_status' => 'pending',
        ], $request->ip(), $request->userAgent());

        $request->session()->put('mfa_verified', false);

        return redirect()->route('mfa.index');
    }

    public function logout(Request $request)
    {
        AuditLog::record($request->user(), 'LOGOUT', null, [], $request->ip(), $request->userAgent());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->isStaff()) {
            return redirect()->to(\App\Support\StaffAccess::home(Auth::user()));
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $this->ensureDemoAdmin($credentials);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (!$user->isStaff()) {
                $errorMsg = $user->is_suspended
                    ? 'Your staff account has been suspended. Please contact the administrator.'
                    : 'This account does not have staff permissions.';

                Auth::logout();

                return back()->withErrors(['email' => $errorMsg])->onlyInput('email');
            }

            $request->session()->regenerate();
            \App\Services\ActivityLogger::log('Staff Login', "Logged into Admin Panel");

            $targetRoute = \App\Support\StaffAccess::home($user);
            return redirect()->intended($targetRoute);
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    /**
     * While testing mode is on, the login page shows a demo admin login.
     * Create that account if it is missing, so the details shown always work.
     */
    private function ensureDemoAdmin(array $credentials): void
    {
        if (! testing_mode()) {
            return;
        }

        $email = (string) config('app.testing_admin_email');
        $password = (string) config('app.testing_admin_password');

        if ($email === '' || $password === ''
            || strcasecmp((string) $credentials['email'], $email) !== 0
            || ! hash_equals($password, (string) $credentials['password'])) {
            return;
        }

        if (\App\Models\User::where('email', $email)->exists()) {
            return;
        }

        (new \App\Models\User)->forceFill([
            'name'              => 'Demo Admin',
            'email'             => $email,
            'password'          => \Illuminate\Support\Facades\Hash::make($password),
            'role'              => 'admin',
            'is_suspended'      => false,
            'email_verified_at' => now(),
        ])->save();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}

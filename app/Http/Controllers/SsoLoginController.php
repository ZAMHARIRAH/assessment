<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SsoLoginController extends Controller
{
    public function login() 
    {
        return view('login');
    }

    public function loginSubmit(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Invalid email or password.');
        }

        $request->session()->regenerate();

        return $this->redirectByRole(Auth::user()?->role);
    }

    public function loginFromSystem1(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'user_id' => ['required'],
            'timestamp' => ['required'],
            'signature' => ['required'],
        ]);

        $email = $request->email;
        $userId = $request->user_id;
        $timestamp = $request->timestamp;
        $signature = $request->signature;

        
        if (now()->timestamp - $timestamp > 300) {
            return redirect()->route('login')
                ->with('error', 'Login link expired.');
        }

        $data = $email . '|' . $userId . '|' . $timestamp;

        $expectedSignature = hash_hmac('sha256', $data, config('services.sso.secret'));

        if (!hash_equals($expectedSignature, $signature)) {
            return redirect()->route('login')
                ->with('error', 'Invalid login signature.');
        }

        $user = User::where('email', $email)
            ->where('dblink_id', $userId)
            ->first();

        if (!$user) {
            return redirect()->route('login')
                ->with('error', 'User not found');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $this->redirectByRole($user->role);
    }

    private function redirectByRole(?string $role)
    {
        return match ($role) {
            'master_admin', 'superadmin', 'system_admin' => redirect()->route('system-admin.assessment.dashboard'),
            'super_admin', 'operator', 'principal' => redirect()->route('admin.assessment.dashboard'),
            'admin', 'teacher' => redirect()->route('assessment.dashboard'),
            default => redirect()->route('login')->with('error', 'User not found'),
        };
    }
}

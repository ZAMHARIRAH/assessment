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

        
        if (now()->timestamp - $timestamp > 60) {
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
                ->with('error', 'Account not found in System 2.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('assessment.dashboard');
    }
}
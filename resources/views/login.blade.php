@extends('layouts.app')

@section('content')
<div class="login-page">
    <div class="login-panel">
        <div class="login-brand">
            <div class="brand-mark">SAS</div>
            <div>
                <p class="eyebrow">Student Assessment System</p>
            </div>
        </div>

        @if (session('error'))
            <div class="alert error">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="login-form">
            @csrf

            <label>
                <span>Email Address</span>
                <input 
                    type="email" 
                    name="email" 
                    value="{{ old('email') }}" 
                    placeholder="Enter your email"
                    required
                    autofocus
                >
            </label>

            <label>
                <span>Password</span>
                <input 
                    type="password" 
                    name="password" 
                    placeholder="Enter your password"
                    required
                >
            </label>

            <button type="submit" class="btn primary login-btn">
                Login
            </button>
        </form>
    </div>
</div>
@endsection
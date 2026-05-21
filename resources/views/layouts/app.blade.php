<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Kidzori Assessment') }}</title>
    <link rel="stylesheet" href="{{ asset('css/assessment.css') }}?v={{ file_exists(public_path('css/assessment.css')) ? filemtime(public_path('css/assessment.css')) : time() }}">
</head>
<body>
    <div class="app-shell standalone-shell">
        <main class="main-content standalone-content" id="mainContent">
            @if ($errors->any())
                <div class="alert error">
                    <strong>Check form input.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>

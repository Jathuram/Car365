<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F4F5F7]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ company_name() }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg?v=car365v2') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg?v=car365v2') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-[#F4F5F7] text-[#181D23] antialiased">
    <!-- Minimal top back link only (standalone auth screen, no website navbar) -->
    <div class="w-full px-5 py-4 sm:px-8 flex items-center justify-between">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#E5E7EB] bg-white px-3 py-1.5 text-[12.5px] font-medium text-[#343D48] hover:bg-[#F1F3F5] hover:text-[#181D23] transition">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Back to {{ company_name() }}
        </a>
    </div>

    <!-- Centered Standalone Auth Workspace -->
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-6">
        @if(session('success') || session('error') || (isset($errors) && $errors->any()))
            <div class="w-full @yield('container_width', 'max-w-[430px]') mb-4">
                <x-alert />
            </div>
        @endif

        <div class="w-full @yield('container_width', 'max-w-[430px]')">
            @yield('content')
        </div>
    </main>

    <!-- Minimal Footer -->
    <footer class="py-4 text-center text-[12px] text-[#667085]">
        &copy; {{ date('Y') }} {{ company_name() }}. All rights reserved.
    </footer>
    @stack('scripts')
</body>
</html>

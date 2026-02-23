<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? config('app.name', 'Game Logger') }}</title>
    <!-- include compiled css via Vite -->
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-gray-100 font-sans text-gray-800">
    <nav class="bg-sky-600 border-b border-sky-700 shadow">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <a href="/" class="font-bold text-lg text-white hover:text-sky-200">{{ config('app.name','Game Logger') }}</a>
            @auth
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-white">Hi, {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm text-red-200 hover:underline">Logout</button>
                    </form>
                </div>
            @endauth
        </div>
    </nav>
    <main class="@yield('main-class','container mx-auto') px-4 py-6">
        @yield('content')
    </main>
</body>
</html>
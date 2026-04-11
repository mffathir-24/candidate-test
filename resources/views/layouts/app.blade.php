    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'CLT Layup Manager') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            body { font-family: 'DM Sans', sans-serif; }
            .font-serif-display { font-family: 'DM Serif Display', serif; }
            .font-mono-code { font-family: 'JetBrains Mono', monospace; }
        </style>
    </head>
    <body class="bg-gray-50 antialiased text-gray-800 min-h-screen flex flex-col">

        <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-6 h-14 flex items-center justify-between">
                <div class="flex items-center">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 mr-8">
                        <div class="w-8 h-8 bg-green-700 rounded-lg flex items-center justify-center text-lg">🌲</div>
                        <div class="flex flex-col leading-none">
                            <span class="font-serif-display text-[15px] text-gray-900">CLT Layup</span>
                            <span class="text-[10px] font-semibold text-gray-400 tracking-widest uppercase mt-0.5">Manager</span>
                        </div>
                    </a>
                    <nav class="hidden md:flex items-center justify-center gap-1" id="top-nav-links">
                        <a href="/dashboard"
                        class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ request()->is('/') || request()->is('') ? 'text-green-700 bg-green-50' : 'text-gray-500 hover:text-gray-800 hover:bg-gray-100' }}">
                            Overview
                        </a>
                        <a href="{{ url('/suplayer') }}"
                        class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ request()->is('/') || request()->is('') ? 'text-green-700 bg-green-50' : 'text-gray-500 hover:text-gray-800 hover:bg-gray-100' }}">
                            Suppliers
                        </a>
                        <a href="{{ url('layups/?view=layups') }}"
                        class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                            Layups
                        </a>
                        <a href="{{ url('layers/?view=layers') }}"
                        class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                            Layers
                        </a>
                        <a href="{{ route('profile.edit') }}"
                        class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ request()->routeIs('profile.*') ? 'text-green-700 bg-green-50' : 'text-gray-500 hover:text-gray-800 hover:bg-gray-100' }}">
                            Settings
                        </a>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <button class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </button>
                    <div class="w-px h-6 bg-gray-200"></div>
                    @auth
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center gap-2.5 cursor-pointer">
                            <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center text-xs font-bold text-green-800">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}{{ strtoupper(substr(strstr(Auth::user()->name, ' '), 1, 1)) }}
                            </div>
                            <div class="hidden sm:block text-right leading-tight">
                                <div class="text-sm font-semibold text-gray-800">{{ Auth::user()->name }}</div>
                                <div class="text-xs text-gray-400">{{ Auth::user()->email }}</div>
                            </div>
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="open" @click.away="open = false" x-transition
                            class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-gray-200 py-1 z-50">
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Profile & Settings
                            </a>
                            <div class="border-t border-gray-100 my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    Log Out
                                </button>
                            </form>
                        </div>
                    </div>
                    @endauth
                </div>
            </div>
        </header>

        <main class="flex-1">
            {{ $slot }}
        </main>

    </body>
    </html>
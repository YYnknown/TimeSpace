<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=playfair-display:500,600,700|manrope:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen text-[color:var(--ts-ink)] bg-[color:var(--ts-cream)] antialiased">
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div class="absolute -top-32 -left-16 h-[420px] w-[420px] rounded-full bg-[radial-gradient(circle_at_center,rgba(197,107,61,0.2),rgba(197,107,61,0))] blur-2xl ts-float"></div>
            <div class="absolute top-24 -right-24 h-[380px] w-[380px] rounded-full bg-[radial-gradient(circle_at_center,rgba(47,111,115,0.2),rgba(47,111,115,0))] blur-2xl"></div>
            <div class="absolute bottom-0 left-1/3 h-[360px] w-[360px] rounded-full bg-[radial-gradient(circle_at_center,rgba(234,223,206,0.7),rgba(234,223,206,0))] blur-3xl"></div>
        </div>

        <div class="min-h-screen flex flex-col justify-center items-center px-6 py-10">
            <div class="w-full max-w-md">
                <a href="/" wire:navigate class="inline-flex items-center gap-3">
                    <span class="text-2xl font-semibold ts-display tracking-wide text-[color:var(--ts-ink)]">TimeSpace</span>
                </a>
            </div>

            <div class="w-full max-w-md mt-6 ts-card px-6 py-6 sm:px-8 sm:py-8">
                {{ $slot }}
            </div>
        </div>
        @livewireScripts
    </body>
</html>

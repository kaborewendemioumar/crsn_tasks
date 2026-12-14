<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'CRSN Tasks') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="font-sans text-gray-900 antialiased">
        <main class="guest-auth-page min-h-screen flex flex-col items-center bg-slate-50 py-8 sm:justify-center sm:py-12">
            <div class="w-full max-w-lg">
                <div class="guest-back-row">
                    @include('components.back-button')
                </div>

                <div class="guest-logo-row">
                    <a href="/" aria-label="Retour à l’accueil">
                        <img src="{{ asset('images/logo_crsn.png') }}" alt="Logo CRSN" class="guest-auth-logo">
                    </a>
                </div>

                <section class="guest-auth-panel w-full rounded-xl border border-slate-200 bg-white shadow-lg">
                    {{ $slot }}
                </section>
            </div>
        </main>

    </body>
</html>
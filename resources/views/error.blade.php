<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $status }} — {{ config('app.name', 'TourMate') }}</title>

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased">
        @php
            $headings = [
                403 => 'You cannot see this',
                404 => 'That page is not here',
                405 => 'That is not something you can do here',
                419 => 'Your session has expired',
                429 => 'Too many requests',
                500 => 'Something went wrong',
                503 => 'Back in a moment',
            ];

            $details = [
                403 => 'This page belongs to somebody else.',
                404 => 'The page may have been moved, or the link may be wrong.',
                405 => 'That link does not do anything on this page. Head back and try again.',
                419 => 'Your session has expired, so the page was not sent. Reload and try once more.',
                429 => 'You have done that a lot in a short time. Wait a moment and try again.',
                500 => 'The problem has been logged. Try again in a moment.',
                503 => 'The app is down for maintenance. Try again shortly.',
            ];

            $heading = $headings[$status] ?? 'Something went wrong';
            $detail = $details[$status] ?? 'Try again in a moment.';
        @endphp

        <div class="flex min-h-screen flex-col bg-surface-page">
            <div class="flex flex-1 items-center justify-center px-4 py-16">
                <div class="w-full max-w-md text-center">
                    <p class="text-sm font-semibold uppercase tracking-wide text-ink-faint">
                        Error {{ $status }}
                    </p>

                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink">
                        {{ $heading }}
                    </h1>

                    <p class="mt-3 text-sm text-ink-muted">
                        {{ $detail }}
                    </p>

                    <div class="mt-8 flex items-center justify-center gap-3">
                        <a href="{{ url('/') }}" class="btn-primary">
                            Go home
                        </a>

                        <a href="{{ url('/tours') }}" class="btn-secondary">
                            Browse trips
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>

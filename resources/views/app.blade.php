<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="referrer" content="no-referrer">

        <title>{{ config('app.name', 'Golden Multi Indotama') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @if (request()->is('gmiit/*'))
            <div id="initial-page-loading" class="fixed inset-0 z-[100] bg-slate-900" role="status" aria-live="polite" aria-busy="true">
                <div class="absolute inset-x-0 bottom-0 top-16 overflow-y-auto bg-slate-50 p-4 sm:p-8 lg:left-72">
                    <div class="mx-auto max-w-7xl space-y-5">
                        <header class="flex items-center gap-4 border-b border-slate-200 pb-5">
                            <div class="h-12 w-12 animate-pulse rounded-2xl bg-orange-200"></div>
                            <div class="flex-1 space-y-2">
                                <div class="h-5 w-56 animate-pulse rounded bg-slate-200"></div>
                                <div class="h-3 w-80 max-w-full animate-pulse rounded bg-slate-100"></div>
                            </div>
                        </header>
                        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                            @foreach (range(1, 4) as $card)
                                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                                    <div class="h-3 w-2/5 animate-pulse rounded bg-slate-200"></div>
                                    <div class="mt-4 h-8 w-1/3 animate-pulse rounded bg-slate-100"></div>
                                </div>
                            @endforeach
                        </div>
                        <section class="rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="mb-5 flex gap-3">
                                <div class="h-10 flex-1 animate-pulse rounded-xl bg-slate-100"></div>
                                <div class="h-10 w-48 animate-pulse rounded-xl bg-slate-100"></div>
                            </div>
                            @foreach (range(1, 8) as $row)
                                <div class="flex gap-4 border-t border-slate-100 py-4">
                                    @foreach (range(1, 5) as $cell)
                                        <div class="h-4 flex-1 animate-pulse rounded bg-slate-100"></div>
                                    @endforeach
                                </div>
                            @endforeach
                        </section>
                    </div>
                </div>
                <span class="sr-only">Memuat modul GMIIT...</span>
            </div>
        @endif
        @inertia
    </body>
</html>

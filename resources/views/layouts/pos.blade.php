<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <style>
            :root {
                {!! $systemUiCssVariables ?? \App\Support\SystemUiSettings::cssVariables() !!}
            }
        </style>
    </head>
    <body class="studio-shell min-h-screen lg:overflow-hidden bg-zinc-100 text-zinc-950 antialiased dark:bg-zinc-950 dark:text-zinc-50">
        <main class="min-h-screen lg:h-screen lg:overflow-hidden">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>

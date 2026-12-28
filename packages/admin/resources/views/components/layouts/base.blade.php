@props([
    'title' => config('app.name'),
])

@php($activeTheme = resolve(\Shopper\Theme\ThemeManager::class)->active())

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ __('filament-panels::layout.direction') }}"
    class="sh min-h-screen scroll-smooth antialiased"
    data-theme="{{ $activeTheme->id }}"
>
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="locale" content="{{ str_replace('_', '-', app()->getLocale()) }}" />
        <meta name="base-url" content="{{ config('app.url') }}" />
        <meta name="dashboard-url" content="{{ config('app.url') . '/' . shopper()->prefix() }}" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />

        @if ($favicon = config('shopper.admin.favicon'))
            <link rel="icon" href="{{ $favicon }}" />
        @else
            <x-shopper::favicons />
        @endif

        <title>{{ $title }} // {{ __('shopper::layout.meta_title') }}</title>

        <link rel="dns-prefetch" href="{{ config('app.url') }}" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap"
            rel="stylesheet"
        />

        {{ shopper()->getRenderHook(\Shopper\View\LayoutRenderHook::HEAD_START) }}

        @filamentStyles
        {{ \Shopper\Facades\Shopper::getThemeLink() }}

        @if ($activeTheme->css)
            <link rel="stylesheet" href="{{ $activeTheme->css }}" />
        @endif

        <script
            defer
            src="{{
                route('shopper.asset', [
                    'id' => get_asset_id('shopper.js'),
                    'file' => 'shopper.js',
                ])
            }}"
        ></script>

        @include('shopper::includes._additional-styles')

        {{ shopper()->getRenderHook(\Shopper\View\LayoutRenderHook::HEAD_END) }}

        <style>
            :root {
                --sidebar-width: {{ \Shopper\Sidebar\sidebar_width() }};
                --sidebar-collapsed-width: {{ \Shopper\Sidebar\sidebar_collapsed_width() }};
            }
        </style>

        <script>
            const loadDarkMode = () => {
                // No choice yet means "system", as in shopper.js and the theme switcher.
                window.theme = localStorage.getItem('theme') ?? 'system'

                if (
                    window.theme === 'dark' ||
                    (window.theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)
                ) {
                    document.documentElement.classList.add('dark')
                }
            }

            loadDarkMode()

            document.addEventListener('livewire:navigated', loadDarkMode)

            // Pre-apply sidebar collapsed state from localStorage before Alpine initialises
            // — prevents the width flash caused by CSS transitions firing on first render
            if (localStorage.getItem('sidebar-is-collapsed') === 'true') {
                document.documentElement.classList.add('sidebar-collapsed')
            }
        </script>
    </head>
    <body
        {{ $attributes->twMerge(['class' => 'sh-body bg-sh-body font-sans']) }}
        data-sidebar-breakpoint="{{ \Shopper\Sidebar\sidebar_breakpoint() }}"
        data-sidebar-collapsible="{{ \Shopper\Sidebar\sidebar_is_collapsible() ? 'true' : 'false' }}"
    >
        {{ shopper()->getRenderHook(\Shopper\View\LayoutRenderHook::BODY_START) }}

        {{ $slot }}

        @livewire(\Filament\Notifications\Livewire\Notifications::class)

        @filamentScripts

        @include('shopper::includes._additional-scripts')

        {{ shopper()->getRenderHook(\Shopper\View\LayoutRenderHook::BODY_END) }}
    </body>
</html>

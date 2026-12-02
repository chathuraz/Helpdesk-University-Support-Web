<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="University Helpdesk for reporting and tracking university support requests.">
    <title>@yield('title', 'University Helpdesk')</title>
    <link rel="preload" href="{{ asset('fonts/work-sans/work-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ route('helpdesk') }}" aria-label="University Helpdesk home">
                <svg class="brand-crest" viewBox="0 0 48 56" aria-hidden="true">
                    <path d="M2 2h44v26c0 14-10 22-22 26C12 50 2 42 2 28Z" fill="#003399"/>
                    <path d="M6 6h36v22c0 11-8 18-18 21C14 46 6 39 6 28Z" fill="#FFFFFF"/>
                    <path d="M10 10h28v18c0 9-6 14-14 17-8-3-14-8-14-17Z" fill="#003399"/>
                    <path d="M15 17h18v4a3 3 0 0 0 0 6v4H15v-4a3 3 0 0 0 0-6Z" fill="#F2A900"/>
                    <path d="M24 18v12" stroke="#003399" stroke-width="1.5" stroke-dasharray="2 2"/>
                </svg>
                <span class="brand-text">
                    <strong>Helpdesk</strong>
                    <span>University Support<br>Services</span>
                </span>
            </a>

            <nav class="header-nav" aria-label="Primary navigation">
                @yield('nav')
            </nav>
        </div>
        <div class="header-bar" aria-hidden="true"></div>
    </header>

    <main id="main-content">
        @yield('content')
    </main>

    @hasSection('footer')
        @yield('footer')
    @else
        <footer class="site-footer">
            <p>&copy; {{ now()->year }} University Helpdesk. All rights reserved.</p>
        </footer>
    @endif

    @yield('dialogs')

    <div class="toast-region" role="status" aria-live="polite">
        <div class="toast" id="toast" hidden>
            <p id="toastMessage"></p>
            <button class="close-button" type="button" id="dismissToast" aria-label="Dismiss">&times;</button>
        </div>
    </div>

    <script src="{{ asset('js/api-client.js') }}"></script>
    @stack('scripts')
</body>
</html>

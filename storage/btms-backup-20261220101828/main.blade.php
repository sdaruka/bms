<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>window.APP_URL = "{{ url('/') }}";</script>
    @auth
        
        <meta name="user-id" content="{{ Auth::user()->id }}">
    @endauth
    @php
        $activeCompany = Auth::check() ? Auth::user()->company : null;
        $systemName = $activeCompany ? $activeCompany->name : 'Bhumis Tailor Management System';
        $systemShortName = $activeCompany ? $activeCompany->name : 'BTMS';
        $systemLogo = ($activeCompany && $activeCompany->logo) ? asset($activeCompany->logo) : asset('images/logo.png');
        $usesAppShell = Auth::check() && !Request::is('/') && !Request::is('showregister');
    @endphp
    
    <title>@hasSection('title') @yield('title') | @endif {{ $systemName }}</title>
    
    {{-- SEO Meta Tags --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'Tailor order and customer management made easy with ' . $systemName . '.')">
    <meta name="keywords" content="@yield('meta_keywords', 'tailor software, order management, customer tracking, tailoring tools')">
    <meta name="author" content="{{ $systemName }}">
    <link rel="canonical" href="{{ url()->current() }}" />

    {{-- Open Graph / Facebook --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', $systemName)">
    <meta property="og:description" content="@yield('meta_description', 'Streamline your tailoring business with smart order workflows.')">
    <meta property="og:image" content="@yield('meta_image', $systemLogo)">
    <meta property="og:site_name" content="{{ $systemName }}">

    {{-- Twitter --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url()->current() }}">
    <meta name="twitter:title" content="@yield('title', $systemName)">
    <meta name="twitter:description" content="@yield('meta_description', 'Streamline your tailoring business with smart order workflows.')">
    <meta name="twitter:image" content="@yield('meta_image', $systemLogo)">

    <!-- <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}"> -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $systemLogo }}">
    <link rel="apple-touch-icon" href="{{ $systemLogo }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <link rel="manifest" href="{{ asset('/manifest.json') }}">
    <meta name="theme-color" content="#1128aeda">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ time() }}">
    @stack('styles')
    <style>
        @media print {
            .sidebar, .navbar, .no-print, #installPopup, .overlay {
                display: none !important;
            }
            .flex-grow-1 {
                margin-left: 0 !important;
                width: 100% !important;
            }
            main.container-fluid {
                padding: 0 !important;
                margin: 0 !important;
            }
            body {
                background-color: white !important;
            }
            .card {
                box-shadow: none !important;
                border: 1px solid #dee2e6 !important;
            }
        }
    </style>
</head>

<body class="@yield('body_class', Request::is('/') ? '' : 'bg-light') {{ $usesAppShell ? 'has-mobile-bottom-nav' : '' }}" x-data="sidebarToggle()">
    <script defer>
    document.addEventListener('alpine:init', () => {
        Alpine.data('sidebarToggle', () => ({
            sidebarOpen: false,
            toggle() {
                this.sidebarOpen = !this.sidebarOpen;
            }
        }));
    });
    
</script>
    <div id="installPopup" style="display:none; position:fixed; bottom:2rem; left:2rem; background:#ffc107; padding:1rem; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.2); z-index:9999;">
        <p>Install {{ $systemShortName }} for fast access and offline support.</p>
        <button id="installButton" class="btn btn-dark btn-sm me-2">Install</button>
        <button id="cancelInstallButton" class="btn btn-outline-dark btn-sm">Cancel</button>
    </div>

    <div class="overlay" id="overlay" x-show="sidebarOpen" @click="sidebarOpen = false" x-transition.opacity style="display: none;"></div>
    
    <div class="d-flex">
        @auth
            @unless (Request::is('/') || Request::is('showregister'))
                {{-- Sidebar is included only if not on root or showregister --}}
                @include('layouts.sidebar')
            @endunless
        @endauth

        <div class="flex-grow-1">
            @auth
                @unless (Request::is('/') || Request::is('showregister'))
                    {{-- Top-nav is included only if not on root or showregister --}}
                    @include('layouts.top-nav')
                @endunless
            @endauth

            <main class="container-fluid p-3">
                @yield('content')
            </main>
        </div>
    </div>
    {{-- Firebase SDK --}}
<script src="https://www.gstatic.com/firebasejs/9.22.2/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.22.2/firebase-messaging-compat.js"></script>

{{-- Modular Scripts --}}
@auth
@include('layouts.partials.firebase-bootstrap')
@include('layouts.partials.fcm-token-handler')

@include('layouts.partials.service-worker-register')
@include('layouts.partials.echo-listeners')
@endauth
{{-- Rest of your scripts --}}


    <script>
document.addEventListener('DOMContentLoaded', function () {
    const statusBadge = document.getElementById('connectivity-status');
    
    function updateStatus() {
        const badges = document.querySelectorAll('#connectivity-status, #connectivity-status-top');
        if (navigator.onLine) {
            badges.forEach(badge => {
                badge.classList.remove('bg-danger');
                badge.classList.add('bg-success');
                badge.innerHTML = '<i class="fa fa-circle me-1"></i> Online';
            });
            // Trigger sync when coming back online
            window.dispatchEvent(new CustomEvent('sync-pending-data'));
        } else {
            badges.forEach(badge => {
                badge.classList.remove('bg-success');
                badge.classList.add('bg-danger');
                badge.innerHTML = '<i class="fa fa-circle-xmark me-1"></i> Offline';
            });
        }
    }

    window.addEventListener('online', updateStatus);
    window.addEventListener('offline', updateStatus);
    updateStatus();

    // Only run if service workers are supported
    if ('serviceWorker' in navigator) {

        // Listen for logout clicks
        document.querySelectorAll('a[href="{{ route('logout') }}"], form[action="{{ route('logout') }}"]').forEach(el => {
            el.addEventListener('click', function (e) {
                // Before logging out, tell SW to clear cache
                if (navigator.serviceWorker.controller) {
                    navigator.serviceWorker.controller.postMessage({ action: 'clearCache' });
                }
            });
        });

    }
});
</script>
    @unless(Request::is('/'))
        <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    @endunless
    <script src="https://cdn.jsdelivr.net/npm/dexie@3/dist/dexie.mjs" type="module"></script>
    <script src="https://unpkg.com/dexie@latest/dist/dexie.js"></script>
    <script src="{{ asset('js/offline-db.js') }}?v={{ time() }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });

            // Auto-focus Select2 search field on open
            $(document).on('select2:open', () => {
                setTimeout(() => {
                    document.querySelector('.select2-search__field').focus();
                }, 50);
            });

            // Initialize Flatpickr for date inputs
            flatpickr('input[type="date"]:not(.no-flatpickr)', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true
            });
        });
    </script>
    
    @stack('scripts')
    @auth
        @include('layouts.partials.quick-account-modal')
        <!-- @unless (Request::is('/') || Request::is('showregister'))
            @include('layouts.mobile-bottom-nav')
        @endunless -->
    @endauth
</body>

</html>

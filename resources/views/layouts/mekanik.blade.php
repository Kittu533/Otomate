<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Otomate Mekanik')</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "inverse-on-surface": "#eff1f3",
                        "secondary-fixed-dim": "#b7c8e1",
                        "background": "#f7f9fb",
                        "surface-container-highest": "#e0e3e5",
                        "surface": "#f7f9fb",
                        "inverse-surface": "#2d3133",
                        "on-error-container": "#93000a",
                        "surface-bright": "#f7f9fb",
                        "primary": "#00288e",
                        "secondary-fixed": "#d3e4fe",
                        "inverse-primary": "#b8c4ff",
                        "on-tertiary-container": "#68c4ff",
                        "on-background": "#191c1e",
                        "surface-dim": "#d8dadc",
                        "primary-fixed": "#dde1ff",
                        "on-primary-fixed-variant": "#173bab",
                        "surface-container-high": "#e6e8ea",
                        "on-surface": "#191c1e",
                        "error": "#ba1a1a",
                        "on-tertiary": "#ffffff",
                        "on-secondary": "#ffffff",
                        "on-secondary-container": "#54647a",
                        "surface-tint": "#3755c3",
                        "on-surface-variant": "#444653",
                        "primary-fixed-dim": "#b8c4ff",
                        "on-error": "#ffffff",
                        "tertiary-fixed": "#c9e6ff",
                        "on-tertiary-fixed": "#001e2f",
                        "on-primary": "#ffffff",
                        "outline": "#757684",
                        "surface-container-lowest": "#ffffff",
                        "primary-container": "#1e40af",
                        "secondary-container": "#d0e1fb",
                        "secondary": "#505f76",
                        "error-container": "#ffdad6",
                        "on-tertiary-fixed-variant": "#004c6e",
                        "on-primary-fixed": "#001453",
                        "tertiary-fixed-dim": "#89ceff",
                        "on-secondary-fixed": "#0b1c30",
                        "surface-container-low": "#f2f4f6",
                        "surface-variant": "#e0e3e5",
                        "on-primary-container": "#a8b8ff",
                        "tertiary": "#003853",
                        "tertiary-container": "#005074",
                        "on-secondary-fixed-variant": "#38485d",
                        "surface-container": "#eceef0",
                        "outline-variant": "#c4c5d5"
                    },
                    borderRadius: {
                        DEFAULT: "0.125rem",
                        lg: "0.25rem",
                        xl: "0.5rem",
                        full: "0.75rem"
                    },
                    spacing: {
                        "gutter-desktop": "24px",
                        "table-cell-padding": "12px 16px",
                        "base-unit": "4px",
                        "container-margin": "24px",
                        "gutter-mobile": "16px"
                    },
                    fontFamily: {
                        "headline-lg": ["Inter"],
                        "label-md": ["Inter"],
                        "headline-md": ["Inter"],
                        "headline-sm": ["Inter"],
                        "body-md": ["Inter"],
                        "headline-lg-mobile": ["Inter"],
                        "body-sm": ["Inter"],
                        "body-lg": ["Inter"]
                    },
                    fontSize: {
                        "headline-lg": ["32px", { lineHeight: "1.2", fontWeight: "700" }],
                        "label-md": ["12px", { lineHeight: "1", letterSpacing: "0.05em", fontWeight: "600" }],
                        "headline-md": ["24px", { lineHeight: "1.3", fontWeight: "600" }],
                        "headline-sm": ["18px", { lineHeight: "1.4", fontWeight: "600" }],
                        "body-md": ["14px", { lineHeight: "1.5", fontWeight: "400" }],
                        "headline-lg-mobile": ["24px", { lineHeight: "1.2", fontWeight: "700" }],
                        "body-sm": ["13px", { lineHeight: "1.5", fontWeight: "400" }],
                        "body-lg": ["16px", { lineHeight: "1.6", fontWeight: "400" }]
                    }
                }
            }
        };
    </script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .material-symbols-outlined.fill {
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        @supports (padding-bottom: env(safe-area-inset-bottom)) {
            .pb-safe {
                padding-bottom: env(safe-area-inset-bottom);
            }
        }

        @yield('extra_styles')
    </style>
</head>
@php
    $user = auth()->user();
    $displayName = $user?->name ?? 'Mekanik Otomate';
    $nameParts = array_values(array_filter(explode(' ', trim($displayName))));
    $initials = collect($nameParts)
        ->take(2)
        ->map(fn (string $part) => mb_substr($part, 0, 1))
        ->implode('');

    if ($initials === '') {
        $initials = mb_substr($displayName, 0, 2) ?: 'MK';
    }

    $navItems = [
        [
            'label' => 'Beranda',
            'route' => route('mekanik.dashboard'),
            'active' => request()->routeIs('mekanik.dashboard'),
            'icon' => 'dashboard',
        ],
        [
            'label' => 'Servis',
            'route' => route('mekanik.jobs.index'),
            'active' => request()->routeIs('mekanik.jobs.*') || request()->routeIs('mekanik.services.*') || request()->routeIs('mekanik.payments.*') || request()->routeIs('mekanik.invoices.*'),
            'icon' => 'history',
        ],
        [
            'label' => 'Input Customer',
            'route' => route('mekanik.customers.create'),
            'active' => request()->routeIs('mekanik.customers.*'),
            'icon' => 'person_add',
        ],
    ];
@endphp
<body class="bg-background text-on-background font-body-md min-h-screen antialiased">
    <header class="md:hidden bg-surface fixed left-0 top-0 z-50 flex h-16 w-full items-center justify-between border-b border-outline-variant px-gutter-desktop">
        <div class="flex items-center gap-4">
            <button class="rounded-full p-2 text-on-surface-variant transition-colors hover:bg-surface-container" type="button" aria-label="Menu">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <span class="text-headline-sm font-headline-sm font-bold text-primary">BengkelPro</span>
        </div>
        <div class="flex items-center gap-2">
            <button class="rounded-full p-2 text-on-surface-variant transition-colors hover:bg-surface-container" type="button" aria-label="Notifikasi">
                <span class="material-symbols-outlined">notifications</span>
            </button>
            <div class="flex h-8 w-8 items-center justify-center rounded-full border border-outline-variant bg-surface-container text-xs font-semibold text-primary">
                {{ $initials }}
            </div>
        </div>
    </header>

    <aside class="hidden lg:flex fixed left-0 top-0 z-40 h-full w-64 flex-col border-r border-outline-variant bg-surface-container-low py-4 shadow-sm">
        <div class="mb-6 flex items-center gap-3 px-6 pb-4">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-sm font-semibold text-on-primary">
                {{ $initials }}
            </div>
            <div>
                <h1 class="text-headline-sm font-headline-sm font-bold text-primary">BengkelPro</h1>
                <p class="text-label-md font-label-md text-on-surface-variant">Manajemen Bengkel</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 px-4">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['route'] }}"
                    class="{{ $item['active'] ? 'bg-secondary-container text-on-secondary-container' : 'text-on-surface-variant hover:bg-surface-variant' }} mx-2 flex items-center gap-3 rounded-lg px-3 py-3 transition-all"
                >
                    <span class="material-symbols-outlined {{ $item['active'] ? 'fill' : '' }}">{{ $item['icon'] }}</span>
                    <span class="text-label-md font-label-md">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="px-6 py-4">
            <a href="{{ route('mekanik.services.create') }}" class="block w-full rounded-lg bg-primary py-3 text-center text-label-md font-label-md text-on-primary shadow-sm transition-colors hover:bg-primary-container">
                Input Servis
            </a>
        </div>

        <div class="mt-auto space-y-1 px-4 pb-4">
            <a href="{{ route('mekanik.customers.create') }}" class="mx-2 flex items-center gap-3 rounded-lg px-3 py-3 text-on-surface-variant transition-all hover:bg-surface-variant">
                <span class="material-symbols-outlined">directions_car</span>
                <span class="text-label-md font-label-md">Kendaraan</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mx-2">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-on-surface-variant transition-all hover:bg-surface-variant">
                    <span class="material-symbols-outlined">logout</span>
                    <span class="text-label-md font-label-md">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="min-h-screen px-gutter-mobile pb-24 pt-20 lg:ml-64 lg:px-gutter-desktop lg:pb-12 lg:pt-8">
        <div class="@yield('page_wrapper_class', 'mx-auto w-full max-w-7xl')">
            @yield('content')
        </div>
    </main>

    @yield('page_scripts')
</body>
</html>

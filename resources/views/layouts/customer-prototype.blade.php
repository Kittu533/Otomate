<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Otomate Customer')</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "inverse-on-surface": "#eff1f3",
                        "inverse-primary": "#b8c4ff",
                        "on-secondary-fixed": "#0b1c30",
                        "primary-container": "#1e40af",
                        "on-tertiary-container": "#68c4ff",
                        "on-background": "#191c1e",
                        "secondary": "#505f76",
                        "outline": "#757684",
                        "secondary-fixed-dim": "#b7c8e1",
                        "background": "#f7f9fb",
                        "secondary-container": "#d0e1fb",
                        "on-primary-fixed": "#001453",
                        "surface-tint": "#3755c3",
                        "tertiary-container": "#005074",
                        "primary": "#00288e",
                        "surface-container-lowest": "#ffffff",
                        "primary-fixed-dim": "#b8c4ff",
                        "tertiary": "#003853",
                        "on-primary-fixed-variant": "#173bab",
                        "surface-dim": "#d8dadc",
                        "on-primary-container": "#a8b8ff",
                        "primary-fixed": "#dde1ff",
                        "on-secondary": "#ffffff",
                        "error": "#ba1a1a",
                        "inverse-surface": "#2d3133",
                        "on-tertiary-fixed": "#001e2f",
                        "on-primary": "#ffffff",
                        "on-secondary-container": "#54647a",
                        "outline-variant": "#c4c5d5",
                        "tertiary-fixed": "#c9e6ff",
                        "surface": "#f7f9fb",
                        "surface-container": "#eceef0",
                        "on-surface-variant": "#444653",
                        "on-tertiary": "#ffffff",
                        "on-error": "#ffffff",
                        "on-surface": "#191c1e",
                        "surface-container-low": "#f2f4f6",
                        "surface-bright": "#f7f9fb",
                        "surface-variant": "#e0e3e5",
                        "error-container": "#ffdad6",
                        "surface-container-highest": "#e0e3e5",
                        "on-error-container": "#93000a",
                        "on-secondary-fixed-variant": "#38485d",
                        "on-tertiary-fixed-variant": "#004c6e",
                        "tertiary-fixed-dim": "#89ceff",
                        "secondary-fixed": "#d3e4fe",
                        "surface-container-high": "#e6e8ea"
                    },
                    borderRadius: {
                        DEFAULT: "0.125rem",
                        lg: "0.25rem",
                        xl: "0.5rem",
                        full: "0.75rem"
                    },
                    spacing: {
                        "gutter-mobile": "16px",
                        "table-cell-padding": "12px 16px",
                        "container-margin": "24px",
                        "base-unit": "4px",
                        "gutter-desktop": "24px"
                    },
                    fontFamily: {
                        "body-sm": ["Inter"],
                        "headline-lg-mobile": ["Inter"],
                        "body-lg": ["Inter"],
                        "headline-sm": ["Inter"],
                        "headline-md": ["Inter"],
                        "headline-lg": ["Inter"],
                        "body-md": ["Inter"],
                        "label-md": ["Inter"]
                    },
                    fontSize: {
                        "body-sm": ["13px", { lineHeight: "1.5", fontWeight: "400" }],
                        "headline-lg-mobile": ["24px", { lineHeight: "1.2", fontWeight: "700" }],
                        "body-lg": ["16px", { lineHeight: "1.6", fontWeight: "400" }],
                        "headline-sm": ["18px", { lineHeight: "1.4", fontWeight: "600" }],
                        "headline-md": ["24px", { lineHeight: "1.3", fontWeight: "600" }],
                        "headline-lg": ["32px", { lineHeight: "1.2", fontWeight: "700" }],
                        "body-md": ["14px", { lineHeight: "1.5", fontWeight: "400" }],
                        "label-md": ["12px", { lineHeight: "1", letterSpacing: "0.05em", fontWeight: "600" }]
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .material-symbols-outlined.fill,
        .icon-fill {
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
<body class="@yield('body_class', 'bg-background text-on-background min-h-screen font-body-sm')">
@yield('content')
@yield('page_scripts')
</body>
</html>

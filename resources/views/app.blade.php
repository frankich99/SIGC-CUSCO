@use('Illuminate\Support\Facades\Vite')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="csp-nonce" content="{{ Vite::cspNonce() }}">

        {{-- Inline script to detect system or stored dark mode preference and apply it immediately without flash --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function() {
                try {
                    const stored = localStorage.getItem('appearance');
                    const appearance = stored || '{{ $appearance ?? "system" }}';

                    if (appearance === 'dark' || (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                } catch (e) {
                    // Fallback
                }
            })();
        </script>

        {{-- Inline script to apply custom institutional branding colors immediately before render --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function() {
                try {
                    const raw = localStorage.getItem('sigc_branding');
                    if (raw) {
                        const b = JSON.parse(raw);
                        if (typeof b.primaryColor === 'string' && /^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(b.primaryColor.trim())) {
                            const color = b.primaryColor.trim();
                            const adjust = function(hex, percent) {
                                let c = hex.replace('#', '');
                                if (c.length === 3) {
                                    c = c.split('').map(function(ch) { return ch + ch; }).join('');
                                }
                                const num = parseInt(c, 16);
                                if (isNaN(num)) return hex;
                                const delta = Math.round(255 * (percent / 100));
                                const clamp = function(v) { return Math.min(255, Math.max(0, v)); };
                                const r = clamp((num >> 16) + delta);
                                const g = clamp(((num >> 8) & 0x00ff) + delta);
                                const bl = clamp((num & 0x0000ff) + delta);
                                return '#' + ((1 << 24) + (r << 16) + (g << 8) + bl).toString(16).slice(1);
                            };
                            const root = document.documentElement;
                            const isDark = root.classList.contains('dark');
                            const hover = isDark ? adjust(color, 14) : adjust(color, -12);
                            const dark = isDark ? adjust(color, -52) : adjust(color, -35);
                            const light = isDark ? adjust(color, -45) : adjust(color, 82);
                            const border = isDark ? adjust(color, -18) : adjust(color, 55);
                            const ring = isDark ? hover : color;
                            root.style.setProperty('--institutional', color);
                            root.style.setProperty('--institutional-hover', hover);
                            root.style.setProperty('--institutional-dark', dark);
                            root.style.setProperty('--institutional-light', light);
                            root.style.setProperty('--institutional-border', border);
                            root.style.setProperty('--color-institutional', color);
                            root.style.setProperty('--color-institutional-hover', hover);
                            root.style.setProperty('--color-institutional-dark', dark);
                            root.style.setProperty('--color-institutional-light', light);
                            root.style.setProperty('--color-institutional-border', border);
                            root.style.setProperty('--primary', color);
                            root.style.setProperty('--color-primary', color);
                            root.style.setProperty('--ring', ring);
                            root.style.setProperty('--color-ring', ring);
                        }
                    }
                } catch (e) {}
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style nonce="{{ Vite::cspNonce() }}">
            html {
                background-color: oklch(1 0 0);
                overflow-x: clip;
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }

            body {
                overflow-x: clip;
                max-width: 100%;
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'SIGC-MDSJ') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased overflow-x-clip min-h-screen">
        <x-inertia::app />
    </body>
</html>

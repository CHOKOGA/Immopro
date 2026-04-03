<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the ImmoPro theme colors --}}
        <style>
            :root {
                --primary-blue: #2563eb;
                --primary-dark: #1e40af;
                --accent-orange: #f97316;
                --accent-yellow: #fbbf24;
                --success-green: #10b981;
                --error-red: #ef4444;
                --text-primary: #1f2937;
                --text-secondary: #6b7280;
                --text-tertiary: #9ca3af;
                --color-background-primary: #ffffff;
                --color-background-secondary: #f8fafc;
                --color-border-secondary: #e5e7eb;
                --color-border-tertiary: #d1d5db;
            }

            html {
                background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
                min-height: 100vh;
            }

            html.dark {
                background: linear-gradient(135deg, #0f172a, #1e293b);
            }

            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
                color: var(--text-primary);
                transition: all 0.3s ease;
            }

            html.dark body {
                color: #f1f5f9;
            }

            /* ImmoPro Logo styles */
            .logo-icon {
                width: 40px;
                height: 40px;
                background: linear-gradient(135deg, var(--primary-blue), var(--accent-orange));
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                color: white;
                box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
                transition: all 0.3s ease;
            }

            .logo-icon:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
            }

            /* Button styles */
            .btn-primary {
                background: var(--primary-blue);
                color: white;
                border: none;
                border-radius: 8px;
                padding: 10px 20px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.15s ease;
                font-size: 14px;
            }

            .btn-primary:hover {
                background: var(--primary-dark);
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
            }

            .btn-secondary {
                background: var(--color-background-secondary);
                color: var(--text-secondary);
                border: 1px solid var(--color-border-secondary);
                border-radius: 8px;
                padding: 10px 20px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.15s ease;
                font-size: 14px;
            }

            .btn-secondary:hover {
                border-color: var(--primary-blue);
                color: var(--primary-blue);
            }

            /* Card styles */
            .card {
                background: var(--color-background-primary);
                border: 1px solid var(--color-border-secondary);
                border-radius: 12px;
                padding: 20px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                transition: all 0.15s ease;
            }

            .card:hover {
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            }

            /* Input styles */
            .input {
                width: 100%;
                border: 1px solid var(--color-border-secondary);
                border-radius: 8px;
                padding: 10px 12px;
                font-size: 14px;
                background: var(--color-background-primary);
                color: var(--text-primary);
                transition: all 0.2s ease;
            }

            .input:focus {
                outline: none;
                border-color: var(--primary-blue);
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            }

            /* Navigation styles */
            .nav-link {
                color: var(--text-secondary);
                text-decoration: none;
                font-weight: 500;
                padding: 8px 12px;
                border-radius: 6px;
                transition: all 0.15s ease;
            }

            .nav-link:hover {
                background: var(--color-background-secondary);
                color: var(--primary-blue);
            }

            .nav-link.active {
                background: var(--primary-blue);
                color: white;
            }

            /* Success and error states */
            .success {
                color: var(--success-green);
                border-color: var(--success-green);
            }

            .error {
                color: var(--error-red);
                border-color: var(--error-red);
            }

            /* Loading states */
            .loading {
                opacity: 0.6;
                pointer-events: none;
            }

            /* Responsive utilities */
            @media (max-width: 768px) {
                .mobile-hidden {
                    display: none;
                }
            }
        </style>

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        {{-- ImmoPro Navigation --}}
        @include('components.navigation')
        
        @inertia
    </body>
</html>

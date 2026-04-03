<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ImmoPro - Plateforme Immobilière Leader</title>
    <style>
        :root {
            --primary-blue: #185FA5;
            --primary-dark: #042C53;
            --accent-orange: #E24B4A;
            --accent-yellow: #F59E0B;
            --accent-green: #1D9E75;
            --accent-purple: #534AB7;
            --success-green: #1D9E75;
            --error-red: #A32D2D;
            --text-primary: #1F2937;
            --text-secondary: #6B7280;
            --text-tertiary: #9CA3AF;
            --border-primary: #E5E7EB;
            --border-secondary: #D1D5DB;
            --border-tertiary: #F3F4F6;
            --bg-primary: #FFFFFF;
            --bg-secondary: #F9FAFB;
            --bg-tertiary: #F3F4F6;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: var(--text-primary);
            background: var(--bg-primary);
            font-size: 14px;
            line-height: 1.6;
        }

        /* Base heading styles - Ensure all headings have explicit font-size and margin */
        h1, h2, h3, h4, h5, h6 {
            font-weight: 600;
            line-height: 1.2;
            color: var(--text-primary);
            margin: 0;
            padding: 0;
        }

        h1 {
            font-size: 42px !important;
            margin-bottom: 16px !important;
        }

        h2 {
            font-size: 28px !important;
            margin-bottom: 12px !important;
        }

        h3 {
            font-size: 24px !important;
            margin-bottom: 10px !important;
        }

        h4 {
            font-size: 20px !important;
            margin-bottom: 8px !important;
        }

        h5 {
            font-size: 18px !important;
            margin-bottom: 6px !important;
        }

        h6 {
            font-size: 16px !important;
            margin-bottom: 4px !important;
        }

        /* Override for specific classes */
        .hero-h1, .hero-title {
            font-size: 42px !important;
            font-weight: 600;
            color: #fff;
            line-height: 1.2;
            margin-bottom: 16px !important;
            max-width: 600px;
        }

        /* Ensure all h1 elements in hero sections have proper styling */
        .hero h1, section.hero h1 {
            font-size: 42px !important;
            font-weight: 600 !important;
            margin-bottom: 16px !important;
            line-height: 1.2 !important;
        }

        .section-title {
            font-size: 28px !important;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 12px !important;
        }

        .cta-title, .cta-heading {
            font-size: 32px !important;
            font-weight: 600;
            color: #fff;
            margin-bottom: 12px !important;
        }

        .footer-heading {
            font-size: 16px !important;
            font-weight: 600;
            color: #fff;
            margin-bottom: 12px !important;
        }

        .feature-title, .property-title {
            font-size: 20px !important;
            font-weight: 600;
            margin-bottom: 8px !important;
        }

        /* Paragraph styles */
        p {
            margin: 0 0 16px 0;
            line-height: 1.6;
        }

        /* Navigation */
        .nav {
            height: 64px;
            background: var(--bg-primary);
            border-bottom: 1px solid var(--border-tertiary);
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 18px;
            font-weight: 600;
            flex-shrink: 0;
            color: var(--primary-blue);
        }

        .logo-sq {
            width: 36px;
            height: 36px;
            background: var(--primary-blue);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(24, 95, 165, 0.2);
        }

        .logo-sq-inner {
            width: 18px;
            height: 18px;
            background: #fff;
            border-radius: 4px;
            opacity: 0.9;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 0;
            margin: 0 auto;
        }

        .nav-link {
            font-size: 14px;
            color: var(--text-secondary);
            padding: 0 16px;
            height: 64px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: color 0.15s;
            border-bottom: 2px solid transparent;
            text-decoration: none;
        }

        .nav-link:hover {
            color: var(--text-primary);
        }

        .nav-link.active {
            color: var(--primary-blue);
            border-bottom-color: var(--primary-blue);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .btn-ghost-nav {
            height: 36px;
            padding: 0 16px;
            border: 1px solid var(--border-secondary);
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            background: transparent;
            color: var(--text-secondary);
            font-family: inherit;
            transition: all 0.15s;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .btn-ghost-nav:hover {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }

        .btn-primary-nav {
            height: 36px;
            padding: 0 16px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            background: var(--primary-blue);
            color: #fff;
            font-family: inherit;
            transition: all 0.15s;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .btn-primary-nav:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(24, 95, 165, 0.3);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-blue) 50%, #2563EB 100%);
            padding: 80px 24px 60px;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAwIiBoZWlnaHQ9IjQwMCIgdmlld0JveD0iMCAwIDYwMCA0MDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxjaXJjbGUgY3g9IjUwIiBjeT0iNTAiIHI9IjIiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSIxNTAiIGN5PSIxMDAiIHI9IjMiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xNSUiLz4KPGNpcmNsZSBjeD0iMzAwIiBjeT0iNzAiIHI9IjIiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSI0NTAiIGN5PSIxMjAiIHI9IjQiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSI1NTAiIGN5PSI4MCIgcj0iMiIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjEpIi8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjIwMCIgcj0iMyIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjE1KSIvPgo8Y2lyY2xlIGN4PSIyMDAiIGN5PSIxNTAiIHI9IjIiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSIzNTAiIGN5PSIyNTAiIHI9IjQiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSI1MDAiIGN5PSIyMDAiIHI9IjIiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSIxNTAiIGN5PSIzMDAiIHI9IjMiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xNSUiLz4KPGNpcmNsZSBjeD0iMzUwIiBjeT0iMzUwIHI9IjIiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSI0NTAiIGN5PSIzMDAiIHI9IjMiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xNSUiLz4KPC9zdmc+') center/cover no-repeat;
            opacity: 0.3;
        }

        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .hero-eyebrow {
            font-size: 12px;
            font-weight: 500;
            color: #85B7EB;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .hero-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--success-green);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        .hero-h1 em {
            color: #85B7EB;
            font-style: normal;
        }

        .hero-sub {
            font-size: 16px;
            color: #B5D4F4;
            line-height: 1.6;
            max-width: 500px;
            margin-bottom: 32px;
        }

        /* Search Panel */
        .search-panel {
            background: var(--bg-primary);
            border-radius: 16px;
            padding: 20px;
            max-width: 700px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .search-tabs {
            display: flex;
            gap: 4px;
            margin-bottom: 16px;
        }

        .stab {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.15s;
            border: none;
            background: transparent;
        }

        .stab.on {
            background: var(--primary-blue);
            color: #fff;
        }

        .search-fields {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr auto;
            gap: 12px;
            align-items: end;
        }

        .sf {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sf-label {
            font-size: 11px;
            font-weight: 500;
            color: var(--text-tertiary);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .sf-input, .sf-select {
            height: 44px;
            border: 1px solid var(--border-secondary);
            border-radius: 8px;
            padding: 0 12px;
            font-size: 13px;
            background: var(--bg-primary);
            color: var(--text-primary);
            font-family: inherit;
            outline: none;
            width: 100%;
            transition: border-color 0.15s;
        }

        .sf-input:focus, .sf-select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(24, 95, 165, 0.1);
        }

        .btn-search {
            height: 44px;
            padding: 0 20px;
            background: var(--primary-blue);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            transition: all 0.15s;
        }

        .btn-search:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(24, 95, 165, 0.3);
        }

        /* Hero Stats */
        .hero-stats {
            display: flex;
            gap: 40px;
            margin-top: 32px;
        }

        .hstat {
            color: #B5D4F4;
        }

        .hstat-num {
            font-size: 24px;
            font-weight: 600;
            color: #fff;
        }

        .hstat-lbl {
            font-size: 12px;
            margin-top: 2px;
        }

        /* Sections */
        .section {
            padding: 60px 24px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 32px;
        }

        .section-title {
            font-size: 28px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .section-sub {
            font-size: 14px;
            color: var(--text-secondary);
            margin-top: 4px;
            margin-bottom: 16px;
        }

        .section-link {
            font-size: 13px;
            color: var(--primary-blue);
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
        }

        .section-link:hover {
            text-decoration: underline;
        }

        /* Property Grid */
        .bien-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .bien-card {
            background: var(--bg-primary);
            border: 1px solid var(--border-tertiary);
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
            color: inherit;
        }

        .bien-card:hover {
            border-color: var(--border-secondary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .bien-img {
            height: 200px;
            background: var(--bg-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            position: relative;
        }

        .bien-badges {
            position: absolute;
            top: 12px;
            left: 12px;
            display: flex;
            gap: 6px;
        }

        .boost-tag {
            font-size: 11px;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .bt-feat {
            background: var(--primary-dark);
            color: #E6F1FB;
        }

        .bt-new {
            background: var(--success-green);
            color: #EAF3DE;
        }

        .bt-urg {
            background: var(--error-red);
            color: #FCEBEB;
        }

        .bt-ai {
            background: var(--accent-purple);
            color: #EEEDFE;
        }

        .fav-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            cursor: pointer;
            border: 1px solid var(--border-tertiary);
            transition: all 0.15s;
        }

        .fav-btn:hover {
            background: var(--accent-orange);
            color: #fff;
            border-color: var(--accent-orange);
        }

        .bien-body {
            padding: 16px;
        }

        .bien-price {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--text-primary);
        }

        .bien-title {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .bien-feats {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
        }

        .bien-feat {
            font-size: 11px;
            color: var(--text-tertiary);
            background: var(--bg-secondary);
            padding: 4px 8px;
            border-radius: 6px;
        }

        .bien-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid var(--border-tertiary);
        }

        .bien-owner {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--text-tertiary);
        }

        .owner-ava {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #E6F1FB;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            font-weight: 500;
            color: var(--primary-blue);
        }

        .bien-views {
            font-size: 11px;
            color: var(--text-tertiary);
        }

        /* Categories */
        .cats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
        }

        .cat-card {
            background: var(--bg-primary);
            border: 1px solid var(--border-tertiary);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
            color: inherit;
        }

        .cat-card:hover {
            border-color: var(--primary-blue);
            background: rgba(24, 95, 165, 0.05);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(24, 95, 165, 0.1);
        }

        .cat-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .cat-name {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 4px;
            color: var(--text-primary);
        }

        .cat-count {
            font-size: 11px;
            color: var(--text-tertiary);
        }

        /* CTA Section */
        .cta-band {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-blue) 50%, #2563EB 100%);
            padding: 80px 24px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta-band::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAwIiBoZWlnaHQ9IjQwMCIgdmlld0JveD0iMCAwIDYwMCA0MDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxjaXJjbGUgY3g9IjUwIiBjeT0iNTAiIHI9IjIiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSIxNTAiIGN5PSIxMDAiIHI9IjMiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xNSUiLz4KPGNpcmNsZSBjeD0iMzAwIiBjeT0iNzAiIHI9IjIiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSI0NTAiIGN5PSIxMjAiIHI9IjQiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIvPgo8Y2lyY2xlIGN4PSI1NTAiIGN5PSI4MCIgcj0iMiIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjEpIi8+Cjwvc3ZnPg==') center/cover no-repeat;
            opacity: 0.2;
        }

        .cta-content {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .cta-sub {
            font-size: 16px;
            color: #B5D4F4;
            margin-bottom: 32px;
            line-height: 1.6;
        }

        .cta-btns {
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cta-btn-primary {
            height: 48px;
            padding: 0 32px;
            background: #fff;
            color: var(--primary-blue);
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .cta-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.3);
        }

        .cta-btn-ghost {
            height: 48px;
            padding: 0 32px;
            background: transparent;
            color: #B5D4F4;
            border: 1px solid #378ADD;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .cta-btn-ghost:hover {
            background: rgba(55, 138, 221, 0.2);
            color: #fff;
        }

        /* Footer */
        .footer {
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-tertiary);
            padding: 48px 24px 24px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 32px;
            margin-bottom: 32px;
        }

        .footer-brand {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-blue);
        }

        .footer-desc {
            font-size: 13px;
            color: var(--text-tertiary);
            line-height: 1.6;
        }

        .footer-col-title {
            font-size: 12px;
            font-weight: 500;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
        }

        .footer-link {
            font-size: 13px;
            color: var(--text-tertiary);
            margin-bottom: 8px;
            cursor: pointer;
            display: block;
            text-decoration: none;
            transition: color 0.15s;
        }

        .footer-link:hover {
            color: var(--text-secondary);
        }

        .footer-bottom {
            border-top: 1px solid var(--border-tertiary);
            padding-top: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: var(--text-tertiary);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .hero-h1, .hero-title {
                font-size: 32px !important;
                margin-bottom: 16px !important;
            }

            .hero h1, section.hero h1 {
                font-size: 32px !important;
                margin-bottom: 16px !important;
            }

            .search-fields {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .btn-search {
                width: 100%;
                justify-content: center;
            }

            .hero-stats {
                flex-direction: column;
                gap: 20px;
            }

            .bien-grid {
                grid-template-columns: 1fr;
            }

            .cats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .cta-btns {
                flex-direction: column;
                align-items: center;
            }

            .cta-btn-primary, .cta-btn-ghost {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="nav">
        <div class="nav-logo">
            <div class="logo-sq">
                <div class="logo-sq-inner"></div>
            </div>
            ImmoPro
        </div>
        <div class="nav-links">
            <a href="#" class="nav-link active">Accueil</a>
            <a href="#" class="nav-link">Acheter</a>
            <a href="#" class="nav-link">Louer</a>
            <a href="#" class="nav-link">Vendre</a>
            <a href="#" class="nav-link">Partenaires</a>
            <a href="#" class="nav-link">Tarifs</a>
        </div>
        <div class="nav-actions">
            <a href="/login" class="btn-ghost-nav">Connexion</a>
            <a href="/register" class="btn-primary-nav">Créer un compte</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <div class="hero-eyebrow">
                <div class="hero-dot"></div>
                Plateforme immobilière de référence — Yaoundé · Douala · Abidjan
            </div>
            <h1 class="hero-h1">
                Trouvez votre bien idéal<br>en <em>toute confiance</em>
            </h1>
            <p class="hero-sub">
                Validation juridique garantie, paiement Mobile Money sécurisé, réservation en 72h. 
                La plateforme immobilière leader pour vos transactions en toute sécurité.
            </p>

            <!-- Search Panel -->
            <div class="search-panel">
                <div class="search-tabs">
                    <button class="stab on">Acheter</button>
                    <button class="stab">Louer</button>
                    <button class="stab">Vendre</button>
                </div>
                <div class="search-fields">
                    <div class="sf">
                        <label class="sf-label">Ville</label>
                        <select class="sf-select">
                            <option>Toutes les villes</option>
                            <option>Yaoundé</option>
                            <option>Douala</option>
                            <option>Abidjan</option>
                            <option>Dakar</option>
                        </select>
                    </div>
                    <div class="sf">
                        <label class="sf-label">Type de bien</label>
                        <select class="sf-select">
                            <option>Tous types</option>
                            <option>Villa</option>
                            <option>Appartement</option>
                            <option>Terrain</option>
                            <option>Bureau</option>
                        </select>
                    </div>
                    <div class="sf">
                        <label class="sf-label">Budget max</label>
                        <select class="sf-select">
                            <option>Tous budgets</option>
                            <option>— 20M XAF</option>
                            <option>20–50M XAF</option>
                            <option>50–100M XAF</option>
                            <option>100M+ XAF</option>
                        </select>
                    </div>
                    <div class="sf">
                        <label class="sf-label">Chambres</label>
                        <select class="sf-select">
                            <option>Peu importe</option>
                            <option>1+</option>
                            <option>2+</option>
                            <option>3+</option>
                            <option>4+</option>
                        </select>
                    </div>
                    <button class="btn-search">
                        🔍 Rechercher
                    </button>
                </div>
            </div>

            <!-- Hero Stats -->
            <div class="hero-stats">
                <div class="hstat">
                    <div class="hstat-num">2,847</div>
                    <div class="hstat-lbl">Biens disponibles</div>
                </div>
                <div class="hstat">
                    <div class="hstat-num">18,523</div>
                    <div class="hstat-lbl">Utilisateurs actifs</div>
                </div>
                <div class="hstat">
                    <div class="hstat-num">1,247</div>
                    <div class="hstat-lbl">Transactions réussies</div>
                </div>
                <div class="hstat">
                    <div class="hstat-num">4.8/5</div>
                    <div class="hstat-lbl">Satisfaction client</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Properties -->
    <section class="section">
        <div class="section-head">
            <div>
                <h2 class="section-title">Biens en vedette</h2>
                <p class="section-sub">Découvrez nos propriétés sélectionnées par nos experts</p>
            </div>
            <a href="#" class="section-link">Voir tout →</a>
        </div>

        <div class="bien-grid">
            <a href="#" class="bien-card">
                <div class="bien-img">
                    🏡
                    <div class="bien-badges">
                        <span class="boost-tag bt-feat">Exclusif</span>
                        <span class="boost-tag bt-new">Nouveau</span>
                    </div>
                    <div class="fav-btn">♡</div>
                </div>
                <div class="bien-body">
                    <div class="bien-price">45,000,000 XAF</div>
                    <div class="bien-title">Villa de luxe à Bastos - 4 chambres avec piscine</div>
                    <div class="bien-feats">
                        <span class="bien-feat">4 chambres</span>
                        <span class="bien-feat">350 m²</span>
                        <span class="bien-feat">Piscine</span>
                    </div>
                    <div class="bien-footer">
                        <div class="bien-owner">
                            <div class="owner-ava">JD</div>
                            <span>Jean Dupont</span>
                        </div>
                        <div class="bien-views">👁 1,247 vues</div>
                    </div>
                </div>
            </a>

            <a href="#" class="bien-card">
                <div class="bien-img">
                    🏢
                    <div class="bien-badges">
                        <span class="boost-tag bt-ai">IA Recommandé</span>
                    </div>
                    <div class="fav-btn">♡</div>
                </div>
                <div class="bien-body">
                    <div class="bien-price">28,000,000 XAF</div>
                    <div class="bien-title">Appartement moderne centre-ville - 3 chambres</div>
                    <div class="bien-feats">
                        <span class="bien-feat">3 chambres</span>
                        <span class="bien-feat">180 m²</span>
                        <span class="bien-feat">Balcon</span>
                    </div>
                    <div class="bien-footer">
                        <div class="bien-owner">
                            <div class="owner-ava">MT</div>
                            <span>Marie Tchuisseu</span>
                        </div>
                        <div class="bien-views">👁 892 vues</div>
                    </div>
                </div>
            </a>

            <a href="#" class="bien-card">
                <div class="bien-img">
                    🏗️
                    <div class="bien-badges">
                        <span class="boost-tag bt-urg">Urgent</span>
                    </div>
                    <div class="fav-btn">♡</div>
                </div>
                <div class="bien-body">
                    <div class="bien-price">15,000,000 XAF</div>
                    <div class="bien-title">Terrain constructible 500 m² - Bonamoussadi</div>
                    <div class="bien-feats">
                        <span class="bien-feat">500 m²</span>
                        <span class="bien-feat">Viabilisé</span>
                        <span class="bien-feat">Clôture</span>
                    </div>
                    <div class="bien-footer">
                        <div class="bien-owner">
                            <div class="owner-ava">PA</div>
                            <span>Pierre Assomo</span>
                        </div>
                        <div class="bien-views">👁 567 vues</div>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- Categories -->
    <section class="section section-alt" style="background: var(--bg-secondary);">
        <div class="section-head">
            <div>
                <h2 class="section-title">Explorer par catégorie</h2>
                <p class="section-sub">Trouvez exactement ce que vous cherchez</p>
            </div>
        </div>

        <div class="cats-grid">
            <a href="#" class="cat-card">
                <div class="cat-icon">🏡</div>
                <div class="cat-name">Villas</div>
                <div class="cat-count">423 biens</div>
            </a>
            <a href="#" class="cat-card">
                <div class="cat-icon">🏢</div>
                <div class="cat-name">Appartements</div>
                <div class="cat-count">1,247 biens</div>
            </a>
            <a href="#" class="cat-card">
                <div class="cat-icon">🏗️</div>
                <div class="cat-name">Terrains</div>
                <div class="cat-count">856 biens</div>
            </a>
            <a href="#" class="cat-card">
                <div class="cat-icon">🏪</div>
                <div class="cat-name">Bureaux</div>
                <div class="cat-count">189 biens</div>
            </a>
            <a href="#" class="cat-card">
                <div class="cat-icon">🏭</div>
                <div class="cat-name">Industriel</div>
                <div class="cat-count">67 biens</div>
            </a>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-band">
        <div class="cta-content">
            <h2 class="cta-title">Prêt à trouver votre bien idéal ?</h2>
            <p class="cta-sub">
                Rejoignez des milliers d'utilisateurs qui ont trouvé leur propriété rêvée 
                grâce à notre plateforme sécurisée et notre accompagnement juridique.
            </p>
            <div class="cta-btns">
                <a href="/register" class="cta-btn-primary">Commencer maintenant</a>
                <a href="#" class="cta-btn-ghost">En savoir plus</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand">
                        <div class="logo-sq" style="width: 28px; height: 28px;">
                            <div class="logo-sq-inner" style="width: 14px; height: 14px;"></div>
                        </div>
                        ImmoPro
                    </div>
                    <p class="footer-desc">
                        La plateforme immobilière de référence en Afrique francophone. 
                        Transactions sécurisées, validation juridique garantie, 
                        accompagnement personnalisé.
                    </p>
                </div>
                
                <div>
                    <div class="footer-col-title">Découvrir</div>
                    <a href="#" class="footer-link">Acheter</a>
                    <a href="#" class="footer-link">Louer</a>
                    <a href="#" class="footer-link">Vendre</a>
                    <a href="#" class="footer-link">Estimer</a>
                </div>
                
                <div>
                    <div class="footer-col-title">Services</div>
                    <a href="#" class="footer-link">Conseil juridique</a>
                    <a href="#" class="footer-link">Financement</a>
                    <a href="#" class="footer-link">Assistance</a>
                    <a href="#" class="footer-link">Partenaires</a>
                </div>
                
                <div>
                    <div class="footer-col-title">À propos</div>
                    <a href="#" class="footer-link">Qui sommes-nous</a>
                    <a href="#" class="footer-link">Carrières</a>
                    <a href="#" class="footer-link">Presse</a>
                    <a href="#" class="footer-link">Contact</a>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div>© 2024 ImmoPro. Tous droits réservés.</div>
                <div>
                    <a href="#" class="footer-link" style="display: inline; margin-right: 16px;">Mentions légales</a>
                    <a href="#" class="footer-link" style="display: inline; margin-right: 16px;">CGU</a>
                    <a href="#" class="footer-link" style="display: inline;">Confidentialité</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Search tabs functionality
        document.querySelectorAll('.stab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.stab').forEach(t => t.classList.remove('on'));
                this.classList.add('on');
            });
        });

        // Favorite buttons
        document.querySelectorAll('.fav-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                this.textContent = this.textContent === '♡' ? '♥' : '♡';
                this.style.color = this.textContent === '♥' ? 'var(--accent-orange)' : '';
            });
        });

        // Search functionality
        document.querySelector('.btn-search').addEventListener('click', function() {
            // Get search values
            const city = document.querySelector('.sf-select').value;
            const type = document.querySelectorAll('.sf-select')[1].value;
            const budget = document.querySelectorAll('.sf-select')[2].value;
            const rooms = document.querySelectorAll('.sf-select')[3].value;
            
            // Redirect to search results page
            window.location.href = `/search?city=${city}&type=${type}&budget=${budget}&rooms=${rooms}`;
        });

        // Smooth scroll for navigation links
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                if (this.getAttribute('href').startsWith('#')) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });
    </script>
</body>
</html>

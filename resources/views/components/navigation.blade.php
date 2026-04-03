{{-- ImmoPro Navigation Component --}}
@if(auth()->check())
    <nav class="navbar">
        <div class="navbar-container">
            {{-- Logo --}}
            <div class="navbar-brand">
                <a href="{{ route('dashboard') }}" class="brand-link">
                    <div class="logo-icon">🏠</div>
                    <span class="brand-text">ImmoPro</span>
                </a>
            </div>

            {{-- Navigation Links --}}
            <div class="navbar-menu">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span>
                    Tableau de bord
                </a>
                
                @if(auth()->user()->role === 'admin' || auth()->user()->role === 'agence')
                    <a href="{{ route('properties.index') }}" class="nav-link {{ request()->routeIs('properties.*') ? 'active' : '' }}">
                        <span class="nav-icon">🏠</span>
                        Biens
                    </a>
                @endif
                
                @if(auth()->user()->role === 'admin' || auth()->user()->role === 'legal')
                    <a href="{{ route('clients.index') }}" class="nav-link {{ request()->routeIs('clients.*') ? 'active' : '' }}">
                        <span class="nav-icon">👥</span>
                        Clients
                    </a>
                @endif
                
                @if(auth()->user()->role === 'legal')
                    <a href="{{ route('legal.dashboard') }}" class="nav-link {{ request()->routeIs('legal.*') ? 'active' : '' }}">
                        <span class="nav-icon">⚖️</span>
                        Juridique
                    </a>
                @endif
                
                <a href="{{ route('analytics') }}" class="nav-link {{ request()->routeIs('analytics') ? 'active' : '' }}">
                    <span class="nav-icon">📈</span>
                    Analytics
                </a>
            </div>

            {{-- User Menu --}}
            <div class="navbar-user">
                <div class="user-dropdown" onclick="toggleDropdown()">
                    <div class="user-avatar">
                        {{ strtoupper(substr(auth()->user()->first_name, 0, 1)) }}{{ strtoupper(substr(auth()->user()->last_name, 0, 1)) }}
                    </div>
                    <span class="user-name">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</span>
                    <span class="dropdown-arrow">▼</span>
                </div>
                
                <div class="dropdown-menu" id="user-dropdown">
                    <div class="dropdown-header">
                        <div class="user-info">
                            <div class="user-name-full">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</div>
                            <div class="user-role">{{ ucfirst(auth()->user()->role) }}</div>
                            <div class="user-email">{{ auth()->user()->email }}</div>
                        </div>
                    </div>
                    
                    <div class="dropdown-divider"></div>
                    
                    <a href="{{ route('profile') }}" class="dropdown-item">
                        <span class="item-icon">👤</span>
                        Mon profil
                    </a>
                    
                    <a href="{{ route('settings') }}" class="dropdown-item">
                        <span class="item-icon">⚙️</span>
                        Paramètres
                    </a>
                    
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.settings') }}" class="dropdown-item">
                            <span class="item-icon">🛠️</span>
                            Administration
                        </a>
                    @endif
                    
                    <div class="dropdown-divider"></div>
                    
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item logout-item">
                            <span class="item-icon">🚪</span>
                            Déconnexion
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <style>
        .navbar {
            background: var(--color-background-primary);
            border-bottom: 1px solid var(--color-border-secondary);
            position: sticky;
            top: 0;
            z-index: 50;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
        }

        .navbar-brand {
            flex-shrink: 0;
        }

        .brand-link {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-primary);
            font-weight: 600;
            font-size: 18px;
        }

        .brand-link:hover {
            color: var(--primary-blue);
        }

        .brand-text {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .navbar-menu {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 14px;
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

        .nav-icon {
            font-size: 16px;
        }

        .navbar-user {
            position: relative;
        }

        .user-dropdown {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .user-dropdown:hover {
            background: var(--color-background-secondary);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-orange));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }

        .user-name {
            font-weight: 500;
            color: var(--text-primary);
            font-size: 14px;
        }

        .dropdown-arrow {
            font-size: 12px;
            color: var(--text-tertiary);
            transition: transform 0.15s ease;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 8px;
            background: var(--color-background-primary);
            border: 1px solid var(--color-border-secondary);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            min-width: 280px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.15s ease;
        }

        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header {
            padding: 16px;
            border-bottom: 1px solid var(--color-border-secondary);
        }

        .user-info {
            text-align: center;
        }

        .user-name-full {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 16px;
            margin-bottom: 4px;
        }

        .user-role {
            display: inline-block;
            background: var(--primary-blue);
            color: white;
            padding: 4px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .user-email {
            color: var(--text-secondary);
            font-size: 12px;
        }

        .dropdown-divider {
            height: 1px;
            background: var(--color-border-secondary);
            margin: 8px 0;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            transition: all 0.15s ease;
            font-size: 14px;
        }

        .dropdown-item:hover {
            background: var(--color-background-secondary);
        }

        .logout-item {
            width: 100%;
            border: none;
            background: none;
            text-align: left;
            cursor: pointer;
            color: var(--error-red);
        }

        .logout-item:hover {
            background: #fef2f2;
        }

        .item-icon {
            font-size: 16px;
            width: 20px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .navbar-menu {
                display: none;
            }
            
            .navbar-container {
                padding: 0 16px;
            }
            
            .user-name {
                display: none;
            }
        }
    </style>

    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('user-dropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('user-dropdown');
            const userDropdown = document.querySelector('.user-dropdown');
            
            if (!userDropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
    </script>
@else
    {{-- Guest navigation --}}
    <nav class="navbar-guest">
        <div class="navbar-container">
            <div class="navbar-brand">
                <a href="{{ route('home') }}" class="brand-link">
                    <div class="logo-icon">🏠</div>
                    <span class="brand-text">ImmoPro</span>
                </a>
            </div>

            <div class="navbar-actions">
                <a href="{{ route('login') }}" class="btn-secondary">Connexion</a>
                <a href="{{ route('register') }}" class="btn-primary">S'inscrire</a>
            </div>
        </div>
    </nav>

    <style>
        .navbar-guest {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--color-border-secondary);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .navbar-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .btn-primary {
            background: var(--primary-blue);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            text-decoration: none;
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
            text-decoration: none;
            transition: all 0.15s ease;
            font-size: 14px;
        }

        .btn-secondary:hover {
            border-color: var(--primary-blue);
            color: var(--primary-blue);
        }
    </style>
@endif

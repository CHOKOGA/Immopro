{{-- Header identique à la page d'accueil --}}
<nav class="nav">
    <div class="nav-logo">
        <div class="logo-sq">
            <div class="logo-sq-inner"></div>
        </div>
        ImmoPro
    </div>
    <div class="nav-links">
        <a href="{{ route('home') }}" class="nav-link">Accueil</a>
        <a href="#" class="nav-link">Acheter</a>
        <a href="#" class="nav-link">Louer</a>
        <a href="#" class="nav-link">Vendre</a>
        <a href="#" class="nav-link">Partenaires</a>
        <a href="#" class="nav-link">Tarifs</a>
    </div>
    <div class="nav-actions">
        <a href="{{ route('login') }}" class="btn-ghost-nav">Connexion</a>
        <a href="{{ route('register') }}" class="btn-primary-nav">Créer un compte</a>
    </div>
</nav>

<style>
/* Navigation - Identique à la page d'accueil */
.nav {
    height: 64px;
    background: #FFFFFF;
    border-bottom: 1px solid #F3F4F6;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 24px;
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
    color: var(--text-primary);
    text-decoration: none;
}

.logo-sq {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: linear-gradient(135deg, #185FA5, #1E40AF, #2563EB);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.logo-sq-inner {
    width: 16px;
    height: 16px;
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
    color: #6B7280;
    padding: 0 16px;
    height: 64px;
    display: flex;
    align-items: center;
    border-bottom: 2px solid transparent;
    text-decoration: none;
    transition: all 0.15s ease;
}

.nav-link:hover {
    color: #1F2937;
}

.nav-link.active {
    color: #185FA5;
    border-bottom-color: #185FA5;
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
    border: 1px solid #D1D5DB;
    border-radius: 6px;
    background: transparent;
    color: #6B7280;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    display: flex;
    align-items: center;
    transition: all 0.15s ease;
}

.btn-ghost-nav:hover {
    background: #F9FAFB;
    color: #1F2937;
}

.btn-primary-nav {
    height: 36px;
    padding: 0 16px;
    border: none;
    border-radius: 6px;
    background: #185FA5;
    color: white;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    display: flex;
    align-items: center;
    transition: all 0.15s ease;
}

.btn-primary-nav:hover {
    background: #042C53;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(24, 95, 165, 0.3);
}

/* Responsive */
@media (max-width: 768px) {
    .nav-links {
        display: none;
    }
    
    .nav {
        padding: 0 16px;
    }
}
</style>

<script>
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

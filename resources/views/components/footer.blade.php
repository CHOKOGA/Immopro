{{-- ImmoPro Footer Component --}}
<footer class="footer">
    <div class="footer-container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-brand">
                    <div class="logo-icon">🏠</div>
                    <span class="brand-text">ImmoPro</span>
                </div>
                <p class="footer-description">
                    La plateforme immobilière de référence pour l'achat, la vente et la location de biens au Cameroun et en Afrique.
                </p>
                <div class="footer-social">
                    <a href="#" class="social-link">
                        <span>📘</span>
                    </a>
                    <a href="#" class="social-link">
                        <span>🐦</span>
                    </a>
                    <a href="#" class="social-link">
                        <span>📷</span>
                    </a>
                    <a href="#" class="social-link">
                        <span>💼</span>
                    </a>
                </div>
            </div>

            <div class="footer-section">
                <h3 class="footer-title">Services</h3>
                <ul class="footer-links">
                    <li><a href="#">Achat immobilier</a></li>
                    <li><a href="#">Location</a></li>
                    <li><a href="#">Vente</a></li>
                    <li><a href="#">Estimation</a></li>
                    <li><a href="#">Conseil juridique</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h3 class="footer-title">Ressources</h3>
                <ul class="footer-links">
                    <li><a href="#">Guide d'achat</a></li>
                    <li><a href="#">Blog immobilier</a></li>
                    <li><a href="#">Actualités</a></li>
                    <li><a href="#">Témoignages</a></li>
                    <li><a href="#">FAQ</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h3 class="footer-title">À propos</h3>
                <ul class="footer-links">
                    <li><a href="#">Qui sommes-nous</a></li>
                    <li><a href="#">Notre équipe</a></li>
                    <li><a href="#">Carrières</a></li>
                    <li><a href="#">Partenaires</a></li>
                    <li><a href="#">Contact</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h3 class="footer-title">Légal</h3>
                <ul class="footer-links">
                    <li><a href="#">Mentions légales</a></li>
                    <li><a href="#">CGU</a></li>
                    <li><a href="#">Politique de confidentialité</a></li>
                    <li><a href="#">Cookies</a></li>
                    <li><a href="#">RGPD</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <p class="copyright">
                    © {{ date('Y') }} ImmoPro. Tous droits réservés.
                </p>
                <div class="footer-bottom-links">
                    <a href="#">Pays desservis</a>
                    <a href="#">Devenir partenaire</a>
                    <a href="#">Support</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<style>
.footer {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary-blue));
    color: white;
    padding: 60px 0 20px;
    margin-top: auto;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.footer-content {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
    gap: 40px;
    margin-bottom: 40px;
}

.footer-section h3 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 20px;
    color: white;
}

.footer-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.footer-brand .brand-text {
    font-size: 20px;
    font-weight: 700;
    color: white;
}

.footer-description {
    color: rgba(255, 255, 255, 0.8);
    line-height: 1.6;
    margin-bottom: 20px;
    font-size: 14px;
}

.footer-social {
    display: flex;
    gap: 12px;
}

.social-link {
    width: 36px;
    height: 36px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    transition: all 0.15s ease;
}

.social-link:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-2px);
}

.footer-links {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-links li {
    margin-bottom: 12px;
}

.footer-links a {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    font-size: 14px;
    transition: color 0.15s ease;
}

.footer-links a:hover {
    color: white;
}

.footer-bottom {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 20px;
}

.footer-bottom-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.copyright {
    color: rgba(255, 255, 255, 0.6);
    font-size: 14px;
}

.footer-bottom-links {
    display: flex;
    gap: 24px;
}

.footer-bottom-links a {
    color: rgba(255, 255, 255, 0.6);
    text-decoration: none;
    font-size: 14px;
    transition: color 0.15s ease;
}

.footer-bottom-links a:hover {
    color: white;
}

@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .footer-bottom-content {
        flex-direction: column;
        gap: 16px;
        text-align: center;
    }
    
    .footer-bottom-links {
        justify-content: center;
    }
}

@media (max-width: 1024px) {
    .footer-content {
        grid-template-columns: 1fr 1fr;
        gap: 30px;
    }
    
    .footer-section:first-child {
        grid-column: 1 / -1;
    }
}
</style>

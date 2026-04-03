{{-- Footer identique à la page d'accueil --}}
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
            <div>© {{ date('Y') }} ImmoPro. Tous droits réservés.</div>
            <div>
                <a href="#" class="footer-link" style="display: inline; margin-right: 16px;">Mentions légales</a>
                <a href="#" class="footer-link" style="display: inline; margin-right: 16px;">CGU</a>
                <a href="#" class="footer-link" style="display: inline;">Confidentialité</a>
            </div>
        </div>
    </div>
</footer>

<style>
/* Footer - Identique à la page d'accueil */
.footer {
    background: #F9FAFB;
    border-top: 1px solid #F3F4F6;
    padding: 48px 24px 24px;
    margin-top: auto;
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
    color: #1F2937;
}

.footer-desc {
    font-size: 13px;
    color: #9CA3AF;
    line-height: 1.6;
}

.footer-col-title {
    font-size: 12px;
    font-weight: 500;
    color: #6B7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
}

.footer-link {
    font-size: 13px;
    color: #9CA3AF;
    margin-bottom: 8px;
    display: block;
    text-decoration: none;
    transition: color 0.15s;
}

.footer-link:hover {
    color: #6B7280;
}

.footer-bottom {
    border-top: 1px solid #F3F4F6;
    padding-top: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    color: #9CA3AF;
}

/* Logo styles for footer */
.logo-sq {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: linear-gradient(135deg, #185FA5, #1E40AF, #2563EB);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.logo-sq-inner {
    width: 14px;
    height: 14px;
    background: #fff;
    border-radius: 4px;
    opacity: 0.9;
}

/* Responsive */
@media (max-width: 768px) {
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 24px;
    }
    
    .footer-bottom {
        flex-direction: column;
        gap: 12px;
        text-align: center;
    }
}

@media (max-width: 1024px) {
    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
    }
}
</style>

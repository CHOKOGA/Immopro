import type { SVGAttributes } from 'react';

export default function ImmoProLogo(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 140 45" xmlns="http://www.w3.org/2000/svg">
            {/* Définitions avancées */}
            <defs>
                {/* Gradient principal */}
                <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style={{stopColor: '#2563EB', stopOpacity: 1}} />
                    <stop offset="50%" style={{stopColor: '#3B82F6', stopOpacity: 1}} />
                    <stop offset="100%" style={{stopColor: '#1D4ED8', stopOpacity: 1}} />
                </linearGradient>
                
                {/* Gradient pour l'ombre */}
                <linearGradient id="shadowGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style={{stopColor: '#1E40AF', stopOpacity: 0.3}} />
                    <stop offset="100%" style={{stopColor: '#3B82F6', stopOpacity: 0.1}} />
                </linearGradient>
                
                {/* Ombre portée */}
                <filter id="logoShadow" x="-50%" y="-50%" width="200%" height="200%">
                    <feGaussianBlur in="SourceAlpha" stdDeviation={2} />
                    <feOffset dx={0} dy={2} result="offsetblur" />
                    <feFlood floodColor="#1E40AF" floodOpacity={0.2} />
                    <feComposite in2="offsetblur" operator="in" />
                    <feMerge>
                        <feMergeNode />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
            </defs>
            
            {/* Groupe du logo avec ombre */}
            <g filter="url(#logoShadow)">
                {/* Icône maison professionnelle */}
                <g transform="translate(8, 8)">
                    {/* Fond subtil */}
                    <circle cx="16" cy="16" r="18" fill="url(#shadowGradient)" opacity="0.1" />
                    
                    {/* Maison principale */}
                    <g fill="url(#logoGradient)">
                        {/* Toit plus élégant */}
                        <path d="M16 4 L28 14 L26 14 L16 6 L6 14 L4 14 Z" />
                        
                        {/* Base maison avec coins arrondis */}
                        <rect x="6" y="14" width="20" height="14" rx="1.5" />
                        
                        {/* Porte avec poignée */}
                        <rect x="12" y="18" width="8" height="10" rx="0.5" fill="#ffffff" />
                        <circle cx="18" cy="23" r="0.5" fill="url(#logoGradient)" />
                        
                        {/* Fenêtres avec croix */}
                        <rect x="7" y="16" width="3" height="3" rx="0.3" fill="#ffffff" />
                        <path d="M8.5 16.5 L8.5 18.5 M7 17.5 L10 17.5" stroke="url(#logoGradient)" strokeWidth="0.5" />
                        
                        <rect x="22" y="16" width="3" height="3" rx="0.3" fill="#ffffff" />
                        <path d="M23.5 16.5 L23.5 18.5 M22 17.5 L25 17.5" stroke="url(#logoGradient)" strokeWidth="0.5" />
                        
                        {/* Cheminée */}
                        <rect x="20" y="10" width="2" height="4" rx="0.3" opacity="0.8" />
                    </g>
                    
                    {/* Éléments décoratifs */}
                    <g opacity="0.6">
                        {/* Petites étoiles */}
                        <circle cx="8" cy="8" r="0.5" fill="url(#logoGradient)" />
                        <circle cx="24" cy="6" r="0.3" fill="url(#logoGradient)" />
                        <circle cx="26" cy="10" r="0.4" fill="url(#logoGradient)" />
                    </g>
                </g>
            </g>
            
            {/* Texte ImmoPro avec typo améliorée */}
            <g transform="translate(45, 0)">
                {/* Ombre du texte */}
                <text x="0.5" y="25.5" fontFamily="Inter, system-ui, sans-serif" fontSize="22" fontWeight="800" fill="#1E40AF" opacity="0.2">
                    ImmoPro
                </text>
                
                {/* Texte principal */}
                <text x="0" y="25" fontFamily="Inter, system-ui, sans-serif" fontSize="22" fontWeight="800" fill="currentColor">
                    Immo
                    <tspan fill="url(#logoGradient)" fontWeight="900">Pro</tspan>
                </text>
                
                {/* Slogan professionnel */}
                <text x="0" y="35" fontFamily="Inter, system-ui, sans-serif" fontSize="9" fontWeight="500" fill="#64748B" letterSpacing="0.5">
                    L'EXPERTISE IMMOBILIÈRE
                </text>
                
                {/* Ligne décorative sous le slogan */}
                <line x1="0" y1="37" x2="60" y2="37" stroke="url(#logoGradient)" strokeWidth="0.5" opacity="0.3" />
            </g>
        </svg>
    );
}

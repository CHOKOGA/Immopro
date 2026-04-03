import type { SVGAttributes } from 'react';

export default function ImmoProLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
            {/* Définitions avancées */}
            <defs>
                {/* Gradient principal */}
                <linearGradient id="iconGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style={{stopColor: '#2563EB', stopOpacity: 1}} />
                    <stop offset="50%" style={{stopColor: '#3B82F6', stopOpacity: 1}} />
                    <stop offset="100%" style={{stopColor: '#1D4ED8', stopOpacity: 1}} />
                </linearGradient>
                
                {/* Gradient pour l'ombre */}
                <linearGradient id="iconShadowGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style={{stopColor: '#1E40AF', stopOpacity: 0.3}} />
                    <stop offset="100%" style={{stopColor: '#3B82F6', stopOpacity: 0.1}} />
                </linearGradient>
                
                {/* Ombre portée */}
                <filter id="iconShadow" x="-50%" y="-50%" width="200%" height="200%">
                    <feGaussianBlur in="SourceAlpha" stdDeviation={1.5} />
                    <feOffset dx={0} dy={1.5} result="offsetblur" />
                    <feFlood floodColor="#1E40AF" floodOpacity={0.3} />
                    <feComposite in2="offsetblur" operator="in" />
                    <feMerge>
                        <feMergeNode />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
            </defs>
            
            {/* Groupe du logo avec ombre */}
            <g filter="url(#iconShadow)">
                {/* Icône maison professionnelle */}
                <g transform="translate(12, 12)">
                    {/* Fond subtil */}
                    <circle cx="12" cy="12" r="14" fill="url(#iconShadowGradient)" opacity="0.15" />
                    
                    {/* Maison principale */}
                    <g fill="url(#iconGradient)">
                        {/* Toit plus élégant */}
                        <path d="M12 2 L22 10 L20 10 L12 4 L4 10 L2 10 Z" />
                        
                        {/* Base maison avec coins arrondis */}
                        <rect x="4" y="10" width="16" height="12" rx="1.2" />
                        
                        {/* Porte avec poignée */}
                        <rect x="8" y="13" width="6" height="9" rx="0.4" fill="#ffffff" />
                        <circle cx="11" cy="17.5" r="0.4" fill="url(#iconGradient)" />
                        
                        {/* Fenêtres avec croix */}
                        <rect x="5" y="12" width="2.5" height="2.5" rx="0.2" fill="#ffffff" />
                        <path d="M6.25 12.5 L6.25 14.25 M5 13.25 L7.5 13.25" stroke="url(#iconGradient)" strokeWidth="0.4" />
                        
                        <rect x="16.5" y="12" width="2.5" height="2.5" rx="0.2" fill="#ffffff" />
                        <path d="M17.75 12.5 L17.75 14.25 M16.5 13.25 L19 13.25" stroke="url(#iconGradient)" strokeWidth="0.4" />
                        
                        {/* Cheminée */}
                        <rect x="15" y="7" width="1.5" height="3" rx="0.2" opacity="0.8" />
                    </g>
                    
                    {/* Éléments décoratifs */}
                    <g opacity="0.7">
                        {/* Petites étoiles */}
                        <circle cx="6" cy="6" r="0.4" fill="url(#iconGradient)" />
                        <circle cx="18" cy="4.5" r="0.25" fill="url(#iconGradient)" />
                        <circle cx="19.5" cy="7.5" r="0.3" fill="url(#iconGradient)" />
                    </g>
                </g>
            </g>
        </svg>
    );
}

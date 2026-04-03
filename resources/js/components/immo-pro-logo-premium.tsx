import type { SVGAttributes } from 'react';

export default function ImmoProLogoPremium(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 160 50" xmlns="http://www.w3.org/2000/svg">
            {/* Définitions premium */}
            <defs>
                {/* Gradient principal premium */}
                <linearGradient id="premiumGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style={{stopColor: '#1E40AF', stopOpacity: 1}} />
                    <stop offset="25%" style={{stopColor: '#2563EB', stopOpacity: 1}} />
                    <stop offset="75%" style={{stopColor: '#3B82F6', stopOpacity: 1}} />
                    <stop offset="100%" style={{stopColor: '#1D4ED8', stopOpacity: 1}} />
                </linearGradient>
                
                {/* Gradient doré pour l'accent */}
                <linearGradient id="goldAccent" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style={{stopColor: '#F59E0B', stopOpacity: 1}} />
                    <stop offset="50%" style={{stopColor: '#FCD34D', stopOpacity: 1}} />
                    <stop offset="100%" style={{stopColor: '#F59E0B', stopOpacity: 1}} />
                </linearGradient>
                
                {/* Ombre premium */}
                <filter id="premiumShadow" x="-50%" y="-50%" width="200%" height="200%">
                    <feGaussianBlur in="SourceAlpha" stdDeviation={3} />
                    <feOffset dx={0} dy={3} result="offsetblur" />
                    <feFlood floodColor="#1E40AF" floodOpacity={0.3} />
                    <feComposite in2="offsetblur" operator="in" />
                    <feMerge>
                        <feMergeNode />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
                
                {/* Effet de brillance */}
                <filter id="shimmer">
                    <feGaussianBlur in="SourceAlpha" stdDeviation={0.5} />
                    <feOffset dx={0} dy={-1} result="offsetblur" />
                    <feFlood floodColor="#ffffff" floodOpacity={0.5} />
                    <feComposite in2="offsetblur" operator="in" />
                    <feMerge>
                        <feMergeNode />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
            </defs>
            
            {/* Groupe premium avec ombre */}
            <g filter="url(#premiumShadow)">
                {/* Icône maison premium */}
                <g transform="translate(10, 10)">
                    {/* Fond premium avec bordure */}
                    <circle cx="15" cy="15" r="20" fill="url(#premiumGradient)" opacity="0.1" />
                    <circle cx="15" cy="15" r="20" fill="none" stroke="url(#premiumGradient)" strokeWidth="0.5" opacity="0.3" />
                    
                    {/* Maison premium */}
                    <g fill="url(#premiumGradient)">
                        {/* Toit premium */}
                        <path d="M15 2 L28 13 L25 13 L15 5 L5 13 L2 13 Z" filter="url(#shimmer)" />
                        
                        {/* Base maison premium */}
                        <rect x="5" y="13" width="20" height="16" rx="2" />
                        
                        {/* Porte premium avec détails */}
                        <rect x="10" y="18" width="10" height="11" rx="0.5" fill="#ffffff" />
                        <circle cx="15" cy="23.5" r="0.6" fill="url(#premiumGradient)" />
                        <rect x="14.5" y="22" width="1" height="3" rx="0.2" fill="url(#goldAccent)" />
                        
                        {/* Fenêtres premium avec détails */}
                        <rect x="6" y="15" width="4" height="4" rx="0.3" fill="#ffffff" />
                        <path d="M8 15.5 L8 18.5 M6 17 L10 17" stroke="url(#premiumGradient)" strokeWidth="0.6" />
                        
                        <rect x="20" y="15" width="4" height="4" rx="0.3" fill="#ffffff" />
                        <path d="M22 15.5 L22 18.5 M20 17 L24 17" stroke="url(#premiumGradient)" strokeWidth="0.6" />
                        
                        {/* Cheminée premium */}
                        <rect x="19" y="8" width="3" height="5" rx="0.3" opacity="0.9" />
                        <rect x="19.5" y="8.5" width="2" height="1" rx="0.2" fill="url(#goldAccent)" />
                    </g>
                    
                    {/* Éléments décoratifs premium */}
                    <g opacity="0.8">
                        {/* Étoiles premium */}
                        <circle cx="7" cy="7" r="0.6" fill="url(#goldAccent)" />
                        <circle cx="23" cy="5" r="0.4" fill="url(#goldAccent)" />
                        <circle cx="25" cy="9" r="0.5" fill="url(#goldAccent)" />
                        <circle cx="5" cy="20" r="0.3" fill="url(#goldAccent)" />
                        <circle cx="27" cy="18" r="0.4" fill="url(#goldAccent)" />
                    </g>
                </g>
            </g>
            
            {/* Texte premium */}
            <g transform="translate(50, 0)">
                {/* Ombre du texte premium */}
                <text x="1" y="26" fontFamily="Inter, system-ui, sans-serif" fontSize="26" fontWeight="900" fill="#1E40AF" opacity="0.25">
                    ImmoPro
                </text>
                
                {/* Texte principal premium */}
                <text x="0" y="25" fontFamily="Inter, system-ui, sans-serif" fontSize="26" fontWeight="900" fill="currentColor">
                    Immo
                    <tspan fill="url(#premiumGradient)" fontWeight="950">Pro</tspan>
                </text>
                
                {/* Badge premium */}
                <g transform="translate(75, 8)">
                    <rect x="0" y="0" width="35" height="12" rx="6" fill="url(#goldAccent)" opacity="0.9" />
                    <text x="17.5" y="8" fontFamily="Inter, system-ui, sans-serif" fontSize="7" fontWeight="700" fill="#ffffff" textAnchor="middle">
                        PREMIUM
                    </text>
                </g>
                
                {/* Slogan premium */}
                <text x="0" y="38" fontFamily="Inter, system-ui, sans-serif" fontSize="10" fontWeight="600" fill="#475569" letterSpacing="1">
                    L'EXPERTISE IMMOBILIÈRE D'EXCEPTION
                </text>
                
                {/* Ligne décorative premium */}
                <line x1="0" y1="41" x2="80" y2="41" stroke="url(#premiumGradient)" strokeWidth="1" opacity="0.4" />
                <line x1="0" y1="43" x2="60" y2="43" stroke="url(#goldAccent)" strokeWidth="0.5" opacity="0.6" />
            </g>
        </svg>
    );
}

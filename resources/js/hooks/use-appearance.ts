import { useEffect } from 'react';

export function initializeTheme(): void {
    const appearance = localStorage.getItem('theme') || 'system';
    
    if (appearance === 'dark') {
        document.documentElement.classList.add('dark');
    } else if (appearance === 'light') {
        document.documentElement.classList.remove('dark');
    } else {
        // System preference
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (prefersDark) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    }
}

export function useAppearance(): {
    appearance: 'light' | 'dark' | 'system';
    setAppearance: (appearance: 'light' | 'dark' | 'system') => void;
} {
    const appearance = (localStorage.getItem('theme') || 'system') as 'light' | 'dark' | 'system';

    const setAppearance = (newAppearance: 'light' | 'dark' | 'system') => {
        localStorage.setItem('theme', newAppearance);
        
        if (newAppearance === 'dark') {
            document.documentElement.classList.add('dark');
        } else if (newAppearance === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            // System preference
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (prefersDark) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }
    };

    return { appearance, setAppearance };
}

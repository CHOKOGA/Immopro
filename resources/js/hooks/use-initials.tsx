import { useCallback } from 'react';

export type GetInitialsFn = (fullName: string) => string;

export function useInitials(): GetInitialsFn {
    return useCallback((fullName: string): string => {
        // Vérifier si fullName est null, undefined ou vide
        if (!fullName || typeof fullName !== 'string') {
            return 'U';
        }

        const names = fullName.trim().split(' ');

        if (names.length === 0) {
            return 'U';
        }

        if (names.length === 1) {
            return names[0].charAt(0).toUpperCase();
        }

        const firstInitial = names[0].charAt(0);
        const lastInitial = names[names.length - 1].charAt(0);

        return `${firstInitial}${lastInitial}`.toUpperCase();
    }, []);
}

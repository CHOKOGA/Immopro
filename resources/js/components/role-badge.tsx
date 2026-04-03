import type { User } from '@/types';

interface RoleBadgeProps {
    user: User;
    className?: string;
}

export function RoleBadge({ user, className = '' }: RoleBadgeProps) {
    const getRoleInfo = (role: string) => {
        switch (role) {
            case 'owner':
                return {
                    label: 'Propriétaire',
                    color: 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
                    icon: '🔑'
                };
            case 'client':
                return {
                    label: 'Client',
                    color: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
                    icon: '🏠'
                };
            default:
                return {
                    label: 'Utilisateur',
                    color: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
                    icon: '👤'
                };
        }
    };

    const roleInfo = getRoleInfo(user?.role || 'user');

    return (
        <span className={`inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-full ${roleInfo.color} ${className}`}>
            <span>{roleInfo.icon}</span>
            {roleInfo.label}
        </span>
    );
}

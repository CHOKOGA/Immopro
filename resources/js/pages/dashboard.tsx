import { Head, usePage } from '@inertiajs/react';
import { Home } from 'lucide-react';
import { useEffect } from 'react';
import { RoleBadge } from '@/components/role-badge';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.dashboard,
    },
];

export default function Dashboard() {
    const { auth } = usePage().props;
    const user = auth?.user || {};

    useEffect(() => {
        if (user.role === 'client') {
            window.location.href = routes.client?.dashboard || '/client/dashboard';
            return;
        }
        if (user.role === 'owner') {
            window.location.href = routes.owner?.dashboard || '/owner/dashboard';
            return;
        }
        if (user.role === 'admin') {
            window.location.href = routes.admin?.dashboard || '/admin/dashboard';
            return;
        }
        if (user.role === 'legal_advisor') {
            window.location.href = '/legal/dashboard';
            return;
        }
    }, [user.role]);

    const firstName = user.first_name || '';
    const lastName = user.last_name || '';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tableau de bord - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* Header avec rôle */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-3xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                            Tableau de bord
                        </h1>
                        <div className="flex items-center gap-3 mt-2">
                            <p className="text-gray-600 dark:text-gray-400">
                                Bienvenue {firstName} {lastName}
                            </p>
                            <RoleBadge user={user} />
                        </div>
                    </div>
                </div>

                {/* Message de redirection */}
                <div className="bg-yellow-50 dark:bg-yellow-900/20 rounded-xl p-6 border border-yellow-200 dark:border-yellow-800">
                    <div className="flex items-center gap-3">
                        <div className="w-12 h-12 bg-yellow-600 text-white rounded-lg flex items-center justify-center">
                            <Home className="w-6 h-6" />
                        </div>
                        <div>
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">
                                Redirection en cours...
                            </h2>
                            <p className="text-sm text-gray-600 dark:text-gray-400">
                                Vous êtes redirigé vers votre espace personnel
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

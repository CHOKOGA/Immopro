import { Head } from '@inertiajs/react';
import { Building2, Plus, Search, Filter } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.dashboard,
    },
    {
        title: 'Propriétés',
        href: routes.properties,
    },
];

export default function Properties() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Propriétés - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* Header */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-3xl font-bold bg-gradient-to-r from-green-600 to-emerald-600 bg-clip-text text-transparent">
                            Propriétés
                        </h1>
                        <p className="text-gray-600 dark:text-gray-400 mt-2">
                            Gérez votre portefeuille immobilier
                        </p>
                    </div>
                    <button className="inline-flex items-center gap-2 bg-gradient-to-r from-green-600 to-emerald-600 text-white px-4 py-2 rounded-lg hover:from-green-700 hover:to-emerald-700 transition-colors">
                        <Plus className="w-4 h-4" />
                        Ajouter une propriété
                    </button>
                </div>

                {/* Filters */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-4">
                    <div className="relative flex-1 max-w-md">
                        <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-4 h-4" />
                        <input
                            type="text"
                            placeholder="Rechercher une propriété..."
                            className="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <button className="inline-flex items-center gap-2 border border-gray-300 dark:border-gray-600 px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <Filter className="w-4 h-4" />
                        Filtres
                    </button>
                </div>

                {/* Properties Grid */}
                <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {[1, 2, 3, 4, 5, 6].map((i) => (
                        <div key={i} className="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-shadow">
                            <div className="aspect-video bg-gradient-to-br from-green-100 to-emerald-100 dark:from-green-900/20 dark:to-emerald-900/20 flex items-center justify-center">
                                <Building2 className="w-12 h-12 text-green-600 dark:text-green-400" />
                            </div>
                            <div className="p-6">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                    Propriété #{i}
                                </h3>
                                <p className="text-gray-600 dark:text-gray-400 text-sm mb-4">
                                    Appartement T3 - 85m² - Centre-ville
                                </p>
                                <div className="flex items-center justify-between">
                                    <span className="text-2xl font-bold text-green-600 dark:text-green-400">
                                        €{250000 + i * 50000}
                                    </span>
                                    <span className="text-sm bg-green-100 dark:bg-green-900/20 text-green-700 dark:text-green-300 px-2 py-1 rounded-full">
                                        Disponible
                                    </span>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>

                {/* Empty State si aucune propriété */}
                <div className="text-center py-12">
                    <Building2 className="w-16 h-16 text-gray-300 dark:text-gray-600 mx-auto mb-4" />
                    <h3 className="text-lg font-medium text-gray-900 dark:text-white mb-2">
                        Aucune propriété trouvée
                    </h3>
                    <p className="text-gray-600 dark:text-gray-400 mb-6">
                        Commencez par ajouter votre première propriété
                    </p>
                    <button className="inline-flex items-center gap-2 bg-gradient-to-r from-green-600 to-emerald-600 text-white px-6 py-3 rounded-lg hover:from-green-700 hover:to-emerald-700 transition-colors">
                        <Plus className="w-4 h-4" />
                        Ajouter une propriété
                    </button>
                </div>
            </div>
        </AppLayout>
    );
}

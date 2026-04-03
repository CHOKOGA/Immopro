import { Head } from '@inertiajs/react';
import { Calendar, Plus, Search, Filter, Clock, Users } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.dashboard,
    },
    {
        title: 'Réservations',
        href: routes.reservations,
    },
];

export default function Reservations() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Réservations - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* Header */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-3xl font-bold bg-gradient-to-r from-green-600 to-emerald-600 bg-clip-text text-transparent">
                            Réservations
                        </h1>
                        <p className="text-gray-600 dark:text-gray-400 mt-2">
                            Gérez vos réservations et visites
                        </p>
                    </div>
                    <button className="inline-flex items-center gap-2 bg-gradient-to-r from-green-600 to-emerald-600 text-white px-4 py-2 rounded-lg hover:from-green-700 hover:to-emerald-700 transition-colors">
                        <Plus className="w-4 h-4" />
                        Nouvelle réservation
                    </button>
                </div>

                {/* Filters */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-4">
                    <div className="relative flex-1 max-w-md">
                        <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-4 h-4" />
                        <input
                            type="text"
                            placeholder="Rechercher une réservation..."
                            className="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <button className="inline-flex items-center gap-2 border border-gray-300 dark:border-gray-600 px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <Filter className="w-4 h-4" />
                        Filtres
                    </button>
                </div>

                {/* Calendar View */}
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
                    <div className="flex items-center justify-between mb-6">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white">
                            Janvier 2024
                        </h2>
                        <div className="flex items-center gap-2">
                            <button className="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                                Précédent
                            </button>
                            <button className="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                                Suivant
                            </button>
                        </div>
                    </div>
                    
                    {/* Calendar Grid */}
                    <div className="grid grid-cols-7 gap-2 mb-4">
                        {['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'].map((day) => (
                            <div key={day} className="text-center text-sm font-medium text-gray-500 dark:text-gray-400 py-2">
                                {day}
                            </div>
                        ))}
                    </div>
                    
                    <div className="grid grid-cols-7 gap-2">
                        {Array.from({ length: 35 }, (_, i) => {
                            const day = i - 2; // Start from Wednesday
                            const isCurrentMonth = day >= 1 && day <= 31;
                            const hasReservation = [5, 8, 12, 15, 20, 25, 28].includes(day);
                            
                            return (
                                <div
                                    key={i}
                                    className={`aspect-square flex items-center justify-center rounded-lg border ${
                                        isCurrentMonth 
                                            ? 'border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'
                                            : 'border-transparent text-gray-400'
                                    } ${hasReservation ? 'bg-green-100 dark:bg-green-900/20 border-green-300 dark:border-green-700' : ''}`}
                                >
                                    {isCurrentMonth ? day : ''}
                                </div>
                            );
                        })}
                    </div>
                </div>

                {/* Reservations List */}
                <div className="space-y-4">
                    <h3 className="text-lg font-semibold text-gray-900 dark:text-white">
                        Réservations à venir
                    </h3>
                    
                    {[
                        { client: 'Jean Dupont', property: 'Appartement T3', date: '2024-01-15 14:00', status: 'Confirmé' },
                        { client: 'Marie Martin', property: 'Studio', date: '2024-01-15 16:00', status: 'En attente' },
                        { client: 'Pierre Bernard', property: 'Maison 4 pièces', date: '2024-01-16 10:00', status: 'Confirmé' },
                        { client: 'Sophie Petit', property: 'Appartement T2', date: '2024-01-16 15:00', status: 'Confirmé' },
                    ].map((reservation, i) => (
                        <div key={i} className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-4">
                                    <div className="w-12 h-12 bg-green-100 dark:bg-green-900/20 rounded-lg flex items-center justify-center">
                                        <Calendar className="w-6 h-6 text-green-600 dark:text-green-400" />
                                    </div>
                                    <div>
                                        <h4 className="font-medium text-gray-900 dark:text-white">
                                            {reservation.property}
                                        </h4>
                                        <div className="flex items-center gap-4 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                            <div className="flex items-center gap-1">
                                                <Users className="w-4 h-4" />
                                                {reservation.client}
                                            </div>
                                            <div className="flex items-center gap-1">
                                                <Clock className="w-4 h-4" />
                                                {reservation.date}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <span className={`inline-flex px-3 py-1 text-xs font-semibold rounded-full ${
                                    reservation.status === 'Confirmé' 
                                        ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300'
                                        : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'
                                }`}>
                                    {reservation.status}
                                </span>
                            </div>
                        </div>
                    ))}
                </div>

                {/* Empty State */}
                <div className="text-center py-12">
                    <Calendar className="w-16 h-16 text-gray-300 dark:text-gray-600 mx-auto mb-4" />
                    <h3 className="text-lg font-medium text-gray-900 dark:text-white mb-2">
                        Aucune réservation trouvée
                    </h3>
                    <p className="text-gray-600 dark:text-gray-400 mb-6">
                        Commencez par créer votre première réservation
                    </p>
                    <button className="inline-flex items-center gap-2 bg-gradient-to-r from-green-600 to-emerald-600 text-white px-6 py-3 rounded-lg hover:from-green-700 hover:to-emerald-700 transition-colors">
                        <Plus className="w-4 h-4" />
                        Nouvelle réservation
                    </button>
                </div>
            </div>
        </AppLayout>
    );
}

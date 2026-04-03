import { Head, usePage } from '@inertiajs/react';
import { User, Settings, Camera, Shield, Bell, CreditCard, MapPin, Mail, Phone, Calendar, Edit } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profil',
        href: routes.profile,
    },
];

export default function Profile() {
    const { auth } = usePage().props;
    const user = auth?.user || {};

    const firstName = user.first_name || '';
    const lastName = user.last_name || '';
    const fullName = `${firstName} ${lastName}`.trim() || 'Utilisateur';
    const email = user.email || '';
    const phoneNumber = user.phone_number || '';
    const role = user.role || '';
    const createdAt = user.created_at ? new Date(user.created_at).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    }) : 'Date inconnue';
    const isVerified = user.email_verified_at !== null;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Mon Profil - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* Header du profil */}
                <div className="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl p-6 shadow-lg">
                    <div className="flex items-center gap-6">
                        <div className="w-24 h-24 bg-white/20 rounded-full flex items-center justify-center">
                            {user.avatar_url ? (
                                <img 
                                    src={user.avatar_url} 
                                    alt={fullName}
                                    className="w-24 h-24 rounded-full object-cover"
                                />
                            ) : (
                                <User className="w-12 h-12 text-white" />
                            )}
                        </div>
                        <div className="flex-1">
                            <h1 className="text-2xl font-bold text-white mb-2">{fullName}</h1>
                            <div className="flex items-center gap-4 text-blue-100">
                                {email && (
                                    <span className="flex items-center gap-1">
                                        <Mail className="w-4 h-4" />
                                        {email}
                                    </span>
                                )}
                                {phoneNumber && (
                                    <span className="flex items-center gap-1">
                                        <Phone className="w-4 h-4" />
                                        {phoneNumber}
                                    </span>
                                )}
                            </div>
                        </div>
                        <div className="text-right">
                            <div className="text-sm text-blue-100 mb-1">Membre depuis</div>
                            <div className="text-lg font-semibold text-white">{createdAt}</div>
                        </div>
                    </div>
                </div>

                {/* Actions rapides */}
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <button className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700 hover:shadow-lg transition-shadow">
                        <div className="flex items-center gap-3 mb-3">
                            <div className="w-10 h-10 bg-blue-100 dark:bg-blue-900/20 rounded-lg flex items-center justify-center">
                                <Edit className="w-5 h-5 text-blue-600 dark:text-blue-400" />
                            </div>
                            <span className="font-medium text-gray-900 dark:text-white">Informations</span>
                        </div>
                        <p className="text-sm text-gray-600 dark:text-gray-400">Modifier vos informations personnelles</p>
                    </button>

                    <button className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700 hover:shadow-lg transition-shadow">
                        <div className="flex items-center gap-3 mb-3">
                            <div className="w-10 h-10 bg-green-100 dark:bg-green-900/20 rounded-lg flex items-center justify-center">
                                <Shield className="w-5 h-5 text-green-600 dark:text-green-400" />
                            </div>
                            <span className="font-medium text-gray-900 dark:text-white">Sécurité</span>
                        </div>
                        <p className="text-sm text-gray-600 dark:text-gray-400">Mot de passe et authentification</p>
                    </button>

                    <button className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700 hover:shadow-lg transition-shadow">
                        <div className="flex items-center gap-3 mb-3">
                            <div className="w-10 h-10 bg-purple-100 dark:bg-purple-900/20 rounded-lg flex items-center justify-center">
                                <Bell className="w-5 h-5 text-purple-600 dark:text-purple-400" />
                            </div>
                            <span className="font-medium text-gray-900 dark:text-white">Notifications</span>
                        </div>
                        <p className="text-sm text-gray-600 dark:text-gray-400">Préférences de notification</p>
                    </button>

                    <button className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700 hover:shadow-lg transition-shadow">
                        <div className="flex items-center gap-3 mb-3">
                            <div className="w-10 h-10 bg-orange-100 dark:bg-orange-900/20 rounded-lg flex items-center justify-center">
                                <CreditCard className="w-5 h-5 text-orange-600 dark:text-orange-400" />
                            </div>
                            <span className="font-medium text-gray-900 dark:text-white">Paiements</span>
                        </div>
                        <p className="text-sm text-gray-600 dark:text-gray-400">Moyens de paiement</p>
                    </button>
                </div>

                {/* Informations détaillées */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-6">Informations personnelles</h2>
                    
                    <div className="grid gap-6 md:grid-cols-2">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nom complet</label>
                            <div className="flex items-center gap-2 p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                <User className="w-4 h-4 text-gray-400" />
                                <span className="text-gray-900 dark:text-white">{fullName}</span>
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                            <div className="flex items-center gap-2 p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                <Mail className="w-4 h-4 text-gray-400" />
                                <span className="text-gray-900 dark:text-white">{email || 'Non renseigné'}</span>
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Téléphone</label>
                            <div className="flex items-center gap-2 p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                <Phone className="w-4 h-4 text-gray-400" />
                                <span className="text-gray-900 dark:text-white">{phoneNumber || 'Non renseigné'}</span>
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Rôle</label>
                            <div className="flex items-center gap-2 p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                <User className="w-4 h-4 text-gray-400" />
                                <span className="text-gray-900 dark:text-white capitalize">{role}</span>
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date d'inscription</label>
                            <div className="flex items-center gap-2 p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                <Calendar className="w-4 h-4 text-gray-400" />
                                <span className="text-gray-900 dark:text-white">{createdAt}</span>
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Statut du compte</label>
                            <div className="flex items-center gap-2 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                <div className={`w-2 h-2 rounded-full ${isVerified ? 'bg-green-500' : 'bg-yellow-500'}`}></div>
                                <span className={isVerified ? 'text-green-700 dark:text-green-400' : 'text-yellow-700 dark:text-yellow-400'}>
                                    {isVerified ? 'Vérifié' : 'En attente de vérification'}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

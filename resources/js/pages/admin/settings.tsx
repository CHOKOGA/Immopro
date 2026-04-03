import { Head } from '@inertiajs/react';
import { Shield, Settings, Users, Database, Globe } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.admin?.dashboard || '/admin/dashboard',
    },
    {
        title: 'Paramètres',
        href: '/admin/settings',
    },
];

export default function AdminSettings() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Paramètres Admin - ImmoPro237" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* Header */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex items-center gap-3">
                        <div className="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                            <Settings className="w-6 h-6 text-purple-600" />
                        </div>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Paramètres Administrateur</h1>
                            <p className="text-gray-600 dark:text-gray-400">Gestion des paramètres système</p>
                        </div>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    {/* Paramètres généraux */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center gap-3 mb-6">
                            <Globe className="w-5 h-5 text-blue-600" />
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Paramètres généraux</h2>
                        </div>
                        
                        <div className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Nom de l'application
                                </label>
                                <input
                                    type="text"
                                    defaultValue="ImmoPro237"
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                />
                            </div>
                            
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Email de contact
                                </label>
                                <input
                                    type="email"
                                    defaultValue="contact@immopro237.com"
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                />
                            </div>
                            
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Fuseau horaire
                                </label>
                                <select className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                    <option>Africa/Douala</option>
                                    <option>Europe/Paris</option>
                                    <option>America/New_York</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {/* Paramètres de sécurité */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center gap-3 mb-6">
                            <Shield className="w-5 h-5 text-green-600" />
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Sécurité</h2>
                        </div>
                        
                        <div className="space-y-4">
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Authentification à deux facteurs</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Renforcer la sécurité des comptes</p>
                                </div>
                                <button className="px-3 py-1 bg-green-100 text-green-700 rounded-lg text-sm font-medium">
                                    Activé
                                </button>
                            </div>
                            
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Session timeout</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Durée de la session utilisateur</p>
                                </div>
                                <select className="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm">
                                    <option>30 minutes</option>
                                    <option>1 heure</option>
                                    <option>2 heures</option>
                                    <option>4 heures</option>
                                </select>
                            </div>
                            
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Password complexity</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Exigences de mot de passe</p>
                                </div>
                                <button className="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg text-sm font-medium">
                                    Configurer
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* Paramètres utilisateurs */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center gap-3 mb-6">
                            <Users className="w-5 h-5 text-purple-600" />
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Gestion des utilisateurs</h2>
                        </div>
                        
                        <div className="space-y-4">
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Inscription automatique</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Permettre les nouvelles inscriptions</p>
                                </div>
                                <button className="px-3 py-1 bg-red-100 text-red-700 rounded-lg text-sm font-medium">
                                    Désactivé
                                </button>
                            </div>
                            
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Vérification email</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Obligatoire pour nouveaux comptes</p>
                                </div>
                                <button className="px-3 py-1 bg-green-100 text-green-700 rounded-lg text-sm font-medium">
                                    Activé
                                </button>
                            </div>
                            
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Rôles par défaut</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Rôle assigné aux nouveaux utilisateurs</p>
                                </div>
                                <select className="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm">
                                    <option>Client</option>
                                    <option>Owner</option>
                                    <option>Legal Advisor</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {/* Paramètres système */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center gap-3 mb-6">
                            <Database className="w-5 h-5 text-orange-600" />
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Système</h2>
                        </div>
                        
                        <div className="space-y-4">
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Sauvegarde automatique</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Fréquence des sauvegardes</p>
                                </div>
                                <select className="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm">
                                    <option>Quotidienne</option>
                                    <option>Hebdomadaire</option>
                                    <option>Mensuelle</option>
                                </select>
                            </div>
                            
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Logs système</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Niveau de détail</p>
                                </div>
                                <select className="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm">
                                    <option>Error</option>
                                    <option>Warning</option>
                                    <option>Info</option>
                                    <option>Debug</option>
                                </select>
                            </div>
                            
                            <div className="flex items-center justify-between">
                                <div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">Maintenance mode</h3>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Activer le mode maintenance</p>
                                </div>
                                <button className="px-3 py-1 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium">
                                    Désactivé
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Actions */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex items-center justify-between">
                        <div>
                            <h3 className="font-medium text-gray-900 dark:text-white">Actions système</h3>
                            <p className="text-sm text-gray-600 dark:text-gray-400">Opérations de maintenance</p>
                        </div>
                        <div className="flex gap-3">
                            <button className="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                Vider le cache
                            </button>
                            <button className="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                                Sauvegarder maintenant
                            </button>
                            <button className="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                                Exporter les données
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

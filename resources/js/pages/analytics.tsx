import { Head, usePage } from '@inertiajs/react';
import { 
    Building2, 
    Users, 
    Calendar, 
    DollarSign, 
    Target, 
    Star, 
    Clock, 
    AlertTriangle, 
    RefreshCw,
    Search,
    Heart,
    FileText,
    CheckCircle,
    BarChart3
} from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Analytics',
        href: '/analytics',
    },
];

export default function Analytics() {
    const { auth } = usePage().props;
    const user = auth?.user || {};
    const role = user.role || '';

    const renderClientAnalytics = () => (
        <div className="space-y-6">
            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">📊 Vos Activités Client</h3>
                
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Search className="w-5 h-5 text-blue-600" />
                            <span className="font-medium text-blue-900 dark:text-blue-100">Recherches effectuées</span>
                        </div>
                        <p className="text-2xl font-bold text-blue-900 dark:text-blue-100">47</p>
                        <p className="text-sm text-blue-600 dark:text-blue-400">Ce mois</p>
                    </div>

                    <div className="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Heart className="w-5 h-5 text-green-600" />
                            <span className="font-medium text-green-900 dark:text-green-100">Favoris sauvegardés</span>
                        </div>
                        <p className="text-2xl font-bold text-green-900 dark:text-green-100">23</p>
                        <p className="text-sm text-green-600 dark:text-green-400">Propriétés</p>
                    </div>

                    <div className="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Calendar className="w-5 h-5 text-purple-600" />
                            <span className="font-medium text-purple-900 dark:text-purple-100">Visites planifiées</span>
                        </div>
                        <p className="text-2xl font-bold text-purple-900 dark:text-purple-100">8</p>
                        <p className="text-sm text-purple-600 dark:text-purple-400">Ce mois</p>
                    </div>
                </div>

                <div className="mt-6">
                    <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">🏠 Propriétés consultées récemment</h4>
                    <div className="space-y-2">
                        <div className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                            <div className="flex items-center gap-3">
                                <Building2 className="w-4 h-4 text-gray-600" />
                                <div>
                                    <p className="font-medium text-gray-900 dark:text-white">Villa Douala - 4 pièces</p>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">150M FCFA • Vue 17 fois</p>
                                </div>
                            </div>
                            <Star className="w-5 h-5 text-yellow-500" />
                        </div>
                        <div className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                            <div className="flex items-center gap-3">
                                <Building2 className="w-4 h-4 text-gray-600" />
                                <div>
                                    <p className="font-medium text-gray-900 dark:text-white">Appartement Yaoundé - 3 pièces</p>
                                    <p className="text-sm text-gray-600 dark:text-gray-400">80M FCFA • Vue 12 fois</p>
                                </div>
                            </div>
                            <Heart className="w-5 h-5 text-red-500" />
                        </div>
                    </div>
                </div>
            </div>

            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">💳 Historique des Paiements</h3>
                <div className="space-y-3">
                    <div className="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <div>
                            <p className="font-medium text-green-900 dark:text-green-100">Réservation Villa Douala</p>
                            <p className="text-sm text-green-600 dark:text-green-400">Payé le 15/01/2024</p>
                        </div>
                        <span className="bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300 px-2 py-1 rounded text-xs">Complété</span>
                    </div>
                    <div className="flex items-center justify-between p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                        <div>
                            <p className="font-medium text-yellow-900 dark:text-yellow-100">Acompte Appartement Yaoundé</p>
                            <p className="text-sm text-yellow-600 dark:text-yellow-400">En attente de paiement</p>
                        </div>
                        <span className="bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300 px-2 py-1 rounded text-xs">En cours</span>
                    </div>
                </div>
            </div>
        </div>
    );

    const renderOwnerAnalytics = () => (
        <div className="space-y-6">
            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">🏢 Performance de vos Propriétés</h3>
                
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Building2 className="w-5 h-5 text-blue-600" />
                            <span className="font-medium text-blue-900 dark:text-blue-100">Vues totales</span>
                        </div>
                        <p className="text-2xl font-bold text-blue-900 dark:text-blue-100">1,247</p>
                        <p className="text-sm text-blue-600 dark:text-blue-400">Ce mois (+15%)</p>
                    </div>

                    <div className="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Users className="w-5 h-5 text-green-600" />
                            <span className="font-medium text-green-900 dark:text-green-100">Contacts reçus</span>
                        </div>
                        <p className="text-2xl font-bold text-green-900 dark:text-green-100">89</p>
                        <p className="text-sm text-green-600 dark:text-green-400">Ce mois</p>
                    </div>

                    <div className="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Star className="w-5 h-5 text-purple-600" />
                            <span className="font-medium text-purple-900 dark:text-purple-100">Favoris reçus</span>
                        </div>
                        <p className="text-2xl font-bold text-purple-900 dark:text-purple-100">34</p>
                        <p className="text-sm text-purple-600 dark:text-purple-400">Total</p>
                    </div>
                </div>

                <div className="mt-6">
                    <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">📈 Top 5 de vos annonces</h4>
                    <div className="space-y-2">
                        <div className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                            <div>
                                <p className="font-medium text-gray-900 dark:text-white">Villa de luxe - Akwa</p>
                                <p className="text-sm text-gray-600 dark:text-gray-400">250M FCFA • 234 vues • 12 contacts</p>
                            </div>
                            <span className="bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300 px-2 py-1 rounded text-xs">Taux: 5.1%</span>
                        </div>
                        <div className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                            <div>
                                <p className="font-medium text-gray-900 dark:text-white">Studio centre-ville</p>
                                <p className="text-sm text-gray-600 dark:text-gray-400">80M FCFA • 189 vues • 8 contacts</p>
                            </div>
                            <span className="bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300 px-2 py-1 rounded text-xs">Taux: 4.2%</span>
                        </div>
                    </div>
                </div>
            </div>

            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">💰 Revenus et Taux de Conversion</h3>
                <div className="grid gap-4 md:grid-cols-2">
                    <div>
                        <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">Revenus mensuels</h4>
                        <p className="text-3xl font-bold text-green-600">2.4M FCFA</p>
                        <p className="text-sm text-gray-600 dark:text-gray-400">+18% vs mois dernier</p>
                    </div>
                    <div>
                        <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">Taux de conversion global</h4>
                        <p className="text-3xl font-bold text-blue-600">4.7%</p>
                        <p className="text-sm text-gray-600 dark:text-gray-400">Moyenne secteur: 3.2%</p>
                    </div>
                </div>
            </div>
        </div>
    );

    const renderLegalAdvisorAnalytics = () => (
        <div className="space-y-6">
            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">⚖️ Performance Juridique</h3>
                
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <FileText className="w-5 h-5 text-blue-600" />
                            <span className="font-medium text-blue-900 dark:text-blue-100">Dossiers traités</span>
                        </div>
                        <p className="text-2xl font-bold text-blue-900 dark:text-blue-100">127</p>
                        <p className="text-sm text-blue-600 dark:text-blue-400">Cette semaine</p>
                    </div>

                    <div className="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <CheckCircle className="w-5 h-5 text-green-600" />
                            <span className="font-medium text-green-900 dark:text-green-100">Dossiers approuvés</span>
                        </div>
                        <p className="text-2xl font-bold text-green-900 dark:text-green-100">89</p>
                        <p className="text-sm text-green-600 dark:text-green-400">Taux: 70%</p>
                    </div>

                    <div className="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Clock className="w-5 h-5 text-yellow-600" />
                            <span className="font-medium text-yellow-900 dark:text-yellow-100">Temps moyen traitement</span>
                        </div>
                        <p className="text-2xl font-bold text-yellow-900 dark:text-yellow-100">18h</p>
                        <p className="text-sm text-yellow-600 dark:text-yellow-400">Objectif: 24h</p>
                    </div>

                    <div className="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <AlertTriangle className="w-5 h-5 text-purple-600" />
                            <span className="font-medium text-purple-900 dark:text-purple-100">Dossiers en retard</span>
                        </div>
                        <p className="text-2xl font-bold text-purple-900 dark:text-purple-100">3</p>
                        <p className="text-sm text-purple-600 dark:text-purple-400">SLA dépassé</p>
                    </div>
                </div>

                <div className="mt-6">
                    <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">📋 Dossiers récents</h4>
                    <div className="space-y-2">
                        <div className="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                            <div>
                                <p className="font-medium text-green-900 dark:text-green-100">Dossier #1245 - Vente Villa</p>
                                <p className="text-sm text-green-600 dark:text-green-400">Traité en 14h • Approuvé</p>
                            </div>
                            <CheckCircle className="w-5 h-5 text-green-600" />
                        </div>
                        <div className="flex items-center justify-between p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                            <div>
                                <p className="font-medium text-yellow-900 dark:text-yellow-100">Dossier #1246 - Location Appart</p>
                                <p className="text-sm text-yellow-600 dark:text-yellow-400">En cours depuis 28h</p>
                            </div>
                            <Clock className="w-5 h-5 text-yellow-600" />
                        </div>
                    </div>
                </div>
            </div>

            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">📊 Qualité de Service</h3>
                <div className="grid gap-4 md:grid-cols-2">
                    <div>
                        <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">Satisfaction client</h4>
                        <p className="text-3xl font-bold text-green-600">4.7/5</p>
                        <p className="text-sm text-gray-600 dark:text-gray-400">Note moyenne</p>
                    </div>
                    <div>
                        <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">Taux de résolution</h4>
                        <p className="text-3xl font-bold text-blue-600">92%</p>
                        <p className="text-sm text-gray-600 dark:text-gray-400">Premier contact</p>
                    </div>
                </div>
            </div>
        </div>
    );

    const renderAdminAnalytics = () => (
        <div className="space-y-6">
            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">👑 Vue d'ensemble de la Plateforme</h3>
                
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Users className="w-5 h-5 text-blue-600" />
                            <span className="font-medium text-blue-900 dark:text-blue-100">Utilisateurs actifs</span>
                        </div>
                        <p className="text-2xl font-bold text-blue-900 dark:text-blue-100">3,421</p>
                        <p className="text-sm text-blue-600 dark:text-blue-400">En ligne</p>
                    </div>

                    <div className="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Building2 className="w-5 h-5 text-green-600" />
                            <span className="font-medium text-green-900 dark:text-green-100">Propriétés actives</span>
                        </div>
                        <p className="text-2xl font-bold text-green-900 dark:text-green-100">1,847</p>
                        <p className="text-sm text-green-600 dark:text-green-400">+127 ce mois</p>
                    </div>

                    <div className="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <DollarSign className="w-5 h-5 text-purple-600" />
                            <span className="font-medium text-purple-900 dark:text-purple-100">Revenus plateforme</span>
                        </div>
                        <p className="text-2xl font-bold text-purple-900 dark:text-purple-100">45.8K €</p>
                        <p className="text-sm text-purple-600 dark:text-purple-400">Ce mois</p>
                    </div>

                    <div className="bg-orange-50 dark:bg-orange-900/20 rounded-lg p-4">
                        <div className="flex items-center gap-3 mb-2">
                            <Target className="w-5 h-5 text-orange-600" />
                            <span className="font-medium text-orange-900 dark:text-orange-100">Taux conversion</span>
                        </div>
                        <p className="text-2xl font-bold text-orange-900 dark:text-orange-100">3.8%</p>
                        <p className="text-sm text-orange-600 dark:text-orange-400">Objectif: 4%</p>
                    </div>
                </div>

                <div className="mt-6">
                    <h4 className="font-medium text-gray-700 dark:text-gray-300 mb-3">📈 Évolution des 30 derniers jours</h4>
                    <div className="h-64 bg-gray-50 dark:bg-gray-900 rounded-lg flex items-center justify-center">
                        <div className="text-center">
                            <BarChart3 className="w-12 h-12 text-gray-400 mx-auto mb-2" />
                            <p className="text-gray-600 dark:text-gray-400">Graphique de croissance</p>
                            <p className="text-sm text-gray-500 dark:text-gray-500">Utilisateurs, propriétés, revenus</p>
                        </div>
                    </div>
                </div>
            </div>

            <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">🚨 Alertes Système</h3>
                <div className="space-y-3">
                    <div className="flex items-center gap-3 p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                        <AlertTriangle className="w-5 h-5 text-red-600" />
                        <div>
                            <p className="font-medium text-red-900 dark:text-red-100">5 dossiers bloqués</p>
                            <p className="text-sm text-red-600 dark:text-red-400">Nécessite intervention manuelle</p>
                        </div>
                    </div>
                    <div className="flex items-center gap-3 p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                        <Clock className="w-5 h-5 text-yellow-600" />
                        <div>
                            <p className="font-medium text-yellow-900 dark:text-yellow-100">Performance serveur</p>
                            <p className="text-sm text-yellow-600 dark:text-yellow-400">Temps réponse: 245ms (Objectif: 200ms)</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );

    // Rendu conditionnel selon le rôle
    const renderAnalyticsByRole = () => {
        switch (role as string) {
            case 'client':
                return renderClientAnalytics();
            case 'owner':
                return renderOwnerAnalytics();
            case 'legal_advisor':
                return renderLegalAdvisorAnalytics();
            case 'admin':
                return renderAdminAnalytics();
            default:
                return (
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <p className="text-center text-gray-600 dark:text-gray-400">
                            Rôle non reconnu. Veuillez contacter l'administrateur.
                        </p>
                    </div>
                );
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Analytics - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* Header avec informations du rôle */}
                <div className="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-xl p-6 shadow-lg">
                    <div className="flex items-center gap-4">
                        <div className="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center">
                            <BarChart3 className="w-6 h-6 text-white" />
                        </div>
                        <div>
                            <h1 className="text-2xl font-bold text-white mb-1">
                                Analytics - {role === 'client' ? 'Client' : 
                                       role === 'owner' ? 'Propriétaire' : 
                                       role === 'legal_advisor' ? 'Conseiller Juridique' : 
                                       role === 'admin' ? 'Administrateur' : 'Utilisateur'}
                            </h1>
                            <p className="text-indigo-100">
                                Vue d'ensemble des métriques et performances spécifiques à votre rôle
                            </p>
                        </div>
                    </div>
                </div>

                {/* Contenu spécifique au rôle */}
                {renderAnalyticsByRole()}
            </div>
        </AppLayout>
    );
}

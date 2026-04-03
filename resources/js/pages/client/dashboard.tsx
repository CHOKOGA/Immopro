import { Head } from '@inertiajs/react';
import { AlertTriangle, Search, Filter, Heart, MapPin, Phone, Mail, Calendar, CreditCard, ChevronRight, Star, XCircle, Building2, Briefcase, Shield, FileText } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.dashboard,
    },
];

export default function ClientDashboard() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tableau de bord Client - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* BANDEAU D'ALERTE CRITIQUE - Élément le plus important */}
                <div className="bg-gradient-to-r from-red-600 to-red-700 rounded-xl p-6 shadow-2xl border border-red-500/30">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-4">
                            <div className="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center animate-pulse">
                                <AlertTriangle className="w-6 h-6 text-white" />
                            </div>
                            <div>
                                <h2 className="text-xl font-bold text-white mb-1">URGENT : Réservation expire dans 8h</h2>
                                <p className="text-red-100">Villa Douala - 4 pièces - 150M FCFA. Payez maintenant pour sécuriser votre bien.</p>
                            </div>
                        </div>
                        <button className="bg-white text-red-600 px-6 py-3 rounded-lg font-semibold hover:bg-red-50 transition-colors flex items-center gap-2 shadow-lg">
                            <CreditCard className="w-5 h-5" />
                            Payer maintenant
                        </button>
                    </div>
                    {/* Barre de progression du temps */}
                    <div className="mt-4">
                        <div className="flex justify-between text-xs text-red-200 mb-1">
                            <span>Temps restant</span>
                            <span>8h 12min</span>
                        </div>
                        <div className="w-full bg-red-800/30 rounded-full h-2">
                            <div className="bg-white rounded-full h-2 w-3/4 animate-pulse"></div>
                        </div>
                    </div>
                </div>

                {/* BARRE DE RECHERCHE AVEC FILTRES ACTIFS */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex flex-col lg:flex-row gap-4">
                        <div className="flex-1 relative">
                            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-5 h-5" />
                            <input
                                type="text"
                                placeholder="Rechercher un bien..."
                                className="w-full pl-10 pr-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500"
                                defaultValue="Douala"
                            />
                        </div>
                        <div className="flex gap-2">
                            {/* Filtres actifs mémorisés */}
                            <div className="flex items-center gap-2 bg-green-100 dark:bg-green-900/20 px-3 py-2 rounded-lg">
                                <span className="text-sm font-medium text-green-700 dark:text-green-300">Douala</span>
                                <button className="text-green-500 hover:text-green-700">
                                    <XCircle className="w-4 h-4" />
                                </button>
                            </div>
                            <div className="flex items-center gap-2 bg-blue-100 dark:bg-blue-900/20 px-3 py-2 rounded-lg">
                                <span className="text-sm font-medium text-blue-700 dark:text-blue-300">Vente</span>
                                <button className="text-blue-500 hover:text-blue-700">
                                    <XCircle className="w-4 h-4" />
                                </button>
                            </div>
                            <div className="flex items-center gap-2 bg-purple-100 dark:bg-purple-900/20 px-3 py-2 rounded-lg">
                                <span className="text-sm font-medium text-purple-700 dark:text-purple-300">2-4 pièces</span>
                                <button className="text-purple-500 hover:text-purple-700">
                                    <XCircle className="w-4 h-4" />
                                </button>
                            </div>
                            <button className="p-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                                <Filter className="w-5 h-5" />
                            </button>
                        </div>
                    </div>
                </div>

                {/* RECOMMANDATIONS IA */}
                <div className="space-y-4">
                    <div className="flex items-center justify-between">
                        <h3 className="text-xl font-semibold text-gray-900 dark:text-white">Recommandations IA pour vous</h3>
                        <span className="text-sm text-gray-500 dark:text-gray-400">Basé sur vos favoris et recherches</span>
                    </div>
                    <div className="grid gap-4 md:grid-cols-3">
                        {/* Recommandation 1 - Score 94% */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-shadow">
                            <div className="relative">
                                <div className="aspect-video bg-gradient-to-br from-green-100 to-emerald-100 dark:from-green-900/20 dark:to-emerald-900/20 flex items-center justify-center">
                                    <Building2 className="w-12 h-12 text-green-600 dark:text-green-400" />
                                </div>
                                {/* Badge de score */}
                                <div className="absolute top-3 right-3 bg-green-600 text-white px-2 py-1 rounded-lg text-sm font-bold">
                                    94% match
                                </div>
                                {/* Boosts */}
                                <div className="absolute top-3 left-3 flex gap-1">
                                    <span className="bg-yellow-500 text-white px-2 py-1 rounded text-xs font-semibold">Vedette</span>
                                    <span className="bg-red-500 text-white px-2 py-1 rounded text-xs font-semibold">Urgent</span>
                                </div>
                            </div>
                            <div className="p-6">
                                <h4 className="font-semibold text-gray-900 dark:text-white mb-2">Appartement Bonamoussadi</h4>
                                <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 mb-3">
                                    <MapPin className="w-4 h-4" />
                                    <span>Douala</span>
                                    <span>•</span>
                                    <span>3 pièces</span>
                                    <span>•</span>
                                    <span>120m²</span>
                                </div>
                                <div className="flex items-center justify-between mb-4">
                                    <span className="text-2xl font-bold text-green-600 dark:text-green-400">85M FCFA</span>
                                    <div className="flex items-center gap-1">
                                        <Star className="w-4 h-4 text-yellow-500 fill-current" />
                                        <span className="text-sm">4.8</span>
                                    </div>
                                </div>
                                <button className="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                    Voir détails
                                </button>
                            </div>
                        </div>

                        {/* Recommandation 2 - Score 87% */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-shadow">
                            <div className="relative">
                                <div className="aspect-video bg-gradient-to-br from-blue-100 to-indigo-100 dark:from-blue-900/20 dark:to-indigo-900/20 flex items-center justify-center">
                                    <Building2 className="w-12 h-12 text-blue-600 dark:text-blue-400" />
                                </div>
                                <div className="absolute top-3 right-3 bg-blue-600 text-white px-2 py-1 rounded-lg text-sm font-bold">
                                    87% match
                                </div>
                                <div className="absolute top-3 left-3">
                                    <span className="bg-purple-500 text-white px-2 py-1 rounded text-xs font-semibold">Nouveau</span>
                                </div>
                            </div>
                            <div className="p-6">
                                <h4 className="font-semibold text-gray-900 dark:text-white mb-2">Villa Akwa</h4>
                                <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 mb-3">
                                    <MapPin className="w-4 h-4" />
                                    <span>Douala</span>
                                    <span>•</span>
                                    <span>4 pièces</span>
                                    <span>•</span>
                                    <span>200m²</span>
                                </div>
                                <div className="flex items-center justify-between mb-4">
                                    <span className="text-2xl font-bold text-green-600 dark:text-green-400">120M FCFA</span>
                                    <div className="flex items-center gap-1">
                                        <Star className="w-4 h-4 text-yellow-500 fill-current" />
                                        <span className="text-sm">4.6</span>
                                    </div>
                                </div>
                                <button className="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                    Voir détails
                                </button>
                            </div>
                        </div>

                        {/* Recommandation 3 - Score 81% */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-shadow">
                            <div className="relative">
                                <div className="aspect-video bg-gradient-to-br from-orange-100 to-red-100 dark:from-orange-900/20 dark:to-red-900/20 flex items-center justify-center">
                                    <Building2 className="w-12 h-12 text-orange-600 dark:text-orange-400" />
                                </div>
                                <div className="absolute top-3 right-3 bg-orange-600 text-white px-2 py-1 rounded-lg text-sm font-bold">
                                    81% match
                                </div>
                            </div>
                            <div className="p-6">
                                <h4 className="font-semibold text-gray-900 dark:text-white mb-2">Studio Bessengué</h4>
                                <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 mb-3">
                                    <MapPin className="w-4 h-4" />
                                    <span>Douala</span>
                                    <span>•</span>
                                    <span>1 pièce</span>
                                    <span>•</span>
                                    <span>45m²</span>
                                </div>
                                <div className="flex items-center justify-between mb-4">
                                    <span className="text-2xl font-bold text-green-600 dark:text-green-400">35M FCFA</span>
                                    <div className="flex items-center gap-1">
                                        <Star className="w-4 h-4 text-yellow-500 fill-current" />
                                        <span className="text-sm">4.5</span>
                                    </div>
                                </div>
                                <button className="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                    Voir détails
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    {/* RÉSERVATIONS ACTIVES */}
                    <div className="lg:col-span-2 space-y-4">
                        <div className="flex items-center justify-between">
                            <h3 className="text-xl font-semibold text-gray-900 dark:text-white">Réservations actives</h3>
                            <button className="text-green-600 hover:text-green-700 dark:text-green-400 dark:hover:text-green-300 text-sm font-medium">
                                Voir tout
                            </button>
                        </div>
                        
                        {/* Réservation 1 - Active avec compte à rebours */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-4">
                                <div className="flex items-center gap-4">
                                    <div className="w-16 h-16 bg-gradient-to-br from-red-100 to-orange-100 dark:from-red-900/20 dark:to-orange-900/20 rounded-lg flex items-center justify-center">
                                        <Building2 className="w-8 h-8 text-red-600 dark:text-red-400" />
                                    </div>
                                    <div>
                                        <h4 className="font-semibold text-gray-900 dark:text-white">Villa Deïdo</h4>
                                        <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                                            <span>150M FCFA</span>
                                            <span>•</span>
                                            <span className="text-red-600 font-medium">Expire dans 8h</span>
                                        </div>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <button className="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                                        Payer maintenant
                                    </button>
                                </div>
                            </div>
                            {/* Barre de progression critique */}
                            <div>
                                <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                                    <span>Temps restant</span>
                                    <span className="text-red-600 font-medium">8h 12min / 72h</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                                    <div className="bg-gradient-to-r from-red-500 to-red-600 rounded-full h-3 w-11/12"></div>
                                </div>
                            </div>
                        </div>

                        {/* Réservation 2 - Expirée */}
                        <div className="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700 opacity-60">
                            <div className="flex items-center justify-between mb-4">
                                <div className="flex items-center gap-4">
                                    <div className="w-16 h-16 bg-gray-200 dark:bg-gray-700 rounded-lg flex items-center justify-center">
                                        <Building2 className="w-8 h-8 text-gray-400" />
                                    </div>
                                    <div>
                                        <h4 className="font-semibold text-gray-500 dark:text-gray-400 line-through">Appartement Makepe</h4>
                                        <div className="flex items-center gap-3 text-sm text-gray-400">
                                            <span>75M FCFA</span>
                                            <span>•</span>
                                            <span>Expiré</span>
                                        </div>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className="bg-red-100 text-red-600 px-3 py-1 rounded-lg text-sm font-medium">
                                        Expiré
                                    </span>
                                </div>
                            </div>
                            <div>
                                <div className="flex justify-between text-xs text-gray-400 mb-1">
                                    <span>Réservation terminée</span>
                                    <span>Il y a 2h</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                                    <div className="bg-gray-400 rounded-full h-3 w-full"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* FAVORIS */}
                    <div className="space-y-4">
                        <div className="flex items-center justify-between">
                            <h3 className="text-xl font-semibold text-gray-900 dark:text-white">Favoris</h3>
                            <span className="bg-green-100 text-green-700 dark:bg-green-900/20 dark:text-green-300 px-2 py-1 rounded-full text-xs font-medium">
                                12 biens
                            </span>
                        </div>
                        
                        <div className="space-y-3">
                            {/* Favori 1 - Disponible */}
                            <div className="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-lg border border-gray-200 dark:border-gray-700">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <h4 className="font-medium text-gray-900 dark:text-white">Appt. Almadies</h4>
                                        <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                            <span>65M FCFA</span>
                                            <span>•</span>
                                            <span className="text-green-600">Disponible</span>
                                        </div>
                                    </div>
                                    <button className="text-red-400 hover:text-red-600 transition-colors">
                                        <Heart className="w-5 h-5 fill-current" />
                                    </button>
                                </div>
                            </div>

                            {/* Favori 2 - Réservé */}
                            <div className="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-lg border border-gray-200 dark:border-gray-700">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <h4 className="font-medium text-gray-900 dark:text-white">Villa Bonabéri</h4>
                                        <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                            <span>180M FCFA</span>
                                            <span>•</span>
                                            <span className="text-orange-600 font-medium">Réservé</span>
                                        </div>
                                    </div>
                                    <button className="text-red-400 hover:text-red-600 transition-colors">
                                        <Heart className="w-5 h-5 fill-current" />
                                    </button>
                                </div>
                            </div>

                            {/* Favori 3 - Nouveau prix */}
                            <div className="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-lg border border-gray-200 dark:border-gray-700">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <h4 className="font-medium text-gray-900 dark:text-white">Studio Bali</h4>
                                        <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                            <span className="line-through">40M FCFA</span>
                                            <span className="text-green-600 font-medium">35M FCFA</span>
                                            <span>•</span>
                                            <span className="bg-green-100 text-green-600 px-1 rounded text-xs">-12%</span>
                                        </div>
                                    </div>
                                    <button className="text-red-400 hover:text-red-600 transition-colors">
                                        <Heart className="w-5 h-5 fill-current" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* PARTENAIRES SUGGÉRÉS */}
                        <div className="mt-6">
                            <h4 className="font-semibold text-gray-900 dark:text-white mb-3">Services recommandés</h4>
                            <div className="space-y-2">
                                <button className="w-full flex items-center gap-3 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors">
                                    <div className="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                                        <Briefcase className="w-4 h-4 text-white" />
                                    </div>
                                    <div className="text-left">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Notaire</div>
                                        <div className="text-xs text-gray-600 dark:text-gray-400">Acte de propriété</div>
                                    </div>
                                    <ChevronRight className="w-4 h-4 text-gray-400 ml-auto" />
                                </button>

                                <button className="w-full flex items-center gap-3 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg hover:bg-green-100 dark:hover:bg-green-900/30 transition-colors">
                                    <div className="w-8 h-8 bg-green-600 rounded-lg flex items-center justify-center">
                                        <Shield className="w-4 h-4 text-white" />
                                    </div>
                                    <div className="text-left">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Avocat</div>
                                        <div className="text-xs text-gray-600 dark:text-gray-400">Conseil juridique</div>
                                    </div>
                                    <ChevronRight className="w-4 h-4 text-gray-400 ml-auto" />
                                </button>

                                <button className="w-full flex items-center gap-3 p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-colors">
                                    <div className="w-8 h-8 bg-purple-600 rounded-lg flex items-center justify-center">
                                        <FileText className="w-4 h-4 text-white" />
                                    </div>
                                    <div className="text-left">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Diagnostiqueur</div>
                                        <div className="text-xs text-gray-600 dark:text-gray-400">Inspection complète</div>
                                    </div>
                                    <ChevronRight className="w-4 h-4 text-gray-400 ml-auto" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {/* AGENDA DES VISITES */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex items-center justify-between mb-6">
                        <h3 className="text-xl font-semibold text-gray-900 dark:text-white">Agenda des visites</h3>
                        <button className="text-green-600 hover:text-green-700 dark:text-green-400 dark:hover:text-green-300 text-sm font-medium">
                            Ajouter une visite
                        </button>
                    </div>
                    
                    <div className="grid gap-4 md:grid-cols-2">
                        {/* Visite 1 - Confirmée */}
                        <div className="flex items-center gap-4 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                            <div className="w-12 h-12 bg-green-600 rounded-lg flex items-center justify-center">
                                <Calendar className="w-6 h-6 text-white" />
                            </div>
                            <div className="flex-1">
                                <h4 className="font-medium text-gray-900 dark:text-white">Villa Deïdo</h4>
                                <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                    <span>Demain 14h00</span>
                                    <span>•</span>
                                    <span className="text-green-600 font-medium">Confirmée</span>
                                </div>
                            </div>
                            <button className="p-2 text-gray-400 hover:text-green-600 transition-colors">
                                <Phone className="w-4 h-4" />
                            </button>
                        </div>

                        {/* Visite 2 - En attente */}
                        <div className="flex items-center gap-4 p-4 bg-orange-50 dark:bg-orange-900/20 rounded-lg border border-orange-200 dark:border-orange-800">
                            <div className="w-12 h-12 bg-orange-600 rounded-lg flex items-center justify-center">
                                <Calendar className="w-6 h-6 text-white" />
                            </div>
                            <div className="flex-1">
                                <h4 className="font-medium text-gray-900 dark:text-white">Appt. Bonamoussadi</h4>
                                <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                    <span>Vendredi 10h00</span>
                                    <span>•</span>
                                    <span className="text-orange-600 font-medium">En attente</span>
                                </div>
                            </div>
                            <button className="p-2 text-gray-400 hover:text-orange-600 transition-colors">
                                <Mail className="w-4 h-4" />
                            </button>
                        </div>

                        {/* Visite 3 - Confirmée */}
                        <div className="flex items-center gap-4 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                            <div className="w-12 h-12 bg-green-600 rounded-lg flex items-center justify-center">
                                <Calendar className="w-6 h-6 text-white" />
                            </div>
                            <div className="flex-1">
                                <h4 className="font-medium text-gray-900 dark:text-white">Studio Bessengué</h4>
                                <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                    <span>Samedi 15h00</span>
                                    <span>•</span>
                                    <span className="text-green-600 font-medium">Confirmée</span>
                                </div>
                            </div>
                            <button className="p-2 text-gray-400 hover:text-green-600 transition-colors">
                                <Phone className="w-4 h-4" />
                            </button>
                        </div>

                        {/* Visite 4 - À planifier */}
                        <div className="flex items-center gap-4 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg border border-gray-200 dark:border-gray-600">
                            <div className="w-12 h-12 bg-gray-400 rounded-lg flex items-center justify-center">
                                <Calendar className="w-6 h-6 text-white" />
                            </div>
                            <div className="flex-1">
                                <h4 className="font-medium text-gray-900 dark:text-white">Villa Akwa</h4>
                                <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400 mt-1">
                                    <span>À planifier</span>
                                    <span>•</span>
                                    <button className="text-blue-600 hover:text-blue-700 font-medium">Proposer</button>
                                </div>
                            </div>
                            <button className="p-2 text-gray-400 hover:text-blue-600 transition-colors">
                                <Calendar className="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

import { Head } from '@inertiajs/react';
import { Building2, FileText, AlertCircle, Target, Zap, User } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.dashboard,
    },
];

export default function OwnerDashboard() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tableau de bord Propriétaire - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* EN-TÊTE PERSONNALISÉ - Contexte immédiat */}
                <div className="bg-gradient-to-r from-purple-600 to-emerald-600 rounded-xl p-6 shadow-lg border border-purple-500/30">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-4">
                            <div className="w-16 h-16 bg-white/20 rounded-lg flex items-center justify-center">
                                <User className="w-8 h-8 text-white" />
                            </div>
                            <div>
                                <h1 className="text-2xl font-bold text-white mb-1">Jean Dupont</h1>
                                <div className="flex items-center gap-3 text-purple-100">
                                    <span className="bg-white/20 px-2 py-1 rounded text-sm">Plan Premium</span>
                                    <span className="text-sm">Crédits boost: 8/15</span>
                                </div>
                            </div>
                        </div>
                        <div className="text-right">
                            <div className="text-2xl font-bold text-white">12</div>
                            <div className="text-sm text-purple-100">Propriétés actives</div>
                        </div>
                    </div>
                </div>

                {/* KPI RÉSERVATIONS ACTIVES - Urgence métier #1 */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex items-center justify-between mb-4">
                        <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Réservations actives</h3>
                        <span className="bg-red-100 text-red-600 px-2 py-1 rounded-full text-xs font-medium animate-pulse">
                            1 expire bientôt
                        </span>
                    </div>
                    
                    <div className="grid gap-4 md:grid-cols-3">
                        <div className="text-center">
                            <div className="text-3xl font-bold text-gray-900 dark:text-white">3</div>
                            <div className="text-sm text-gray-600 dark:text-gray-400">Actives</div>
                        </div>
                        <div className="text-center">
                            <div className="text-3xl font-bold text-green-600 dark:text-green-400">2</div>
                            <div className="text-sm text-gray-600 dark:text-gray-400">Confirmées</div>
                        </div>
                        <div className="text-center">
                            <div className="text-3xl font-bold text-orange-600 dark:text-orange-400">1</div>
                            <div className="text-sm text-gray-600 dark:text-gray-400">En attente</div>
                        </div>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    {/* GRAPHIQUE VUES 30 JOURS + DONUT PORTEFEUILLE */}
                    <div className="lg:col-span-2 space-y-4">
                        {/* Graphique vues 30 jours */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-6">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Vues sur 30 jours</h3>
                                <span className="text-xs text-green-600 bg-green-100 dark:bg-green-900/20 px-2 py-1 rounded-full">
                                    +15% vs mois dernier
                                </span>
                            </div>
                            
                            {/* Courbe ascendante simulée */}
                            <div className="space-y-2">
                                <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                                    <span>1</span>
                                    <div className="flex-1 h-8 bg-gray-100 dark:bg-gray-700 rounded relative">
                                        <div className="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-green-500 to-green-400 rounded h-3/4"></div>
                                    </div>
                                    <span className="text-right text-xs">234</span>
                                </div>
                                <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                                    <span>15</span>
                                    <div className="flex-1 h-8 bg-gray-100 dark:bg-gray-700 rounded relative">
                                        <div className="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-green-500 to-green-400 rounded h-5/6"></div>
                                    </div>
                                    <span className="text-right text-xs">567</span>
                                </div>
                                <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                                    <span>30</span>
                                    <div className="flex-1 h-8 bg-gray-100 dark:bg-gray-700 rounded relative">
                                        <div className="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-green-500 to-green-400 rounded-full"></div>
                                    </div>
                                    <span className="text-right text-xs font-medium">892</span>
                                </div>
                            </div>
                        </div>

                        {/* Tableau des meilleures annonces */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Meilleures annonces</h3>
                                <span className="text-sm text-gray-500 dark:text-gray-400">Triées par vues</span>
                            </div>
                            
                            <div className="space-y-3">
                                {/* Studio 47 vues - En rouge pour attirer l'œil */}
                                <div className="flex items-center justify-between p-3 bg-red-50 dark:bg-red-900/20 rounded-lg border border-red-200 dark:border-red-800">
                                    <div className="flex items-center gap-3">
                                        <div className="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center">
                                            <Building2 className="w-5 h-5 text-red-600 dark:text-red-400" />
                                        </div>
                                        <div>
                                            <div className="font-medium text-gray-900 dark:text-white">Studio Bali</div>
                                            <div className="text-xs text-gray-500 dark:text-gray-400">45m² • 35M FCFA</div>
                                        </div>
                                    </div>
                                    <div className="text-right">
                                        <div className="text-lg font-bold text-red-600 dark:text-red-400">47</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">vues/jour</div>
                                        <div className="text-xs text-orange-600 font-medium">2.1% conv.</div>
                                    </div>
                                </div>
                                
                                {/* Villa 32 vues */}
                                <div className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                    <div className="flex items-center gap-3">
                                        <div className="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                            <Building2 className="w-5 h-5 text-blue-600 dark:text-blue-400" />
                                        </div>
                                        <div>
                                            <div className="font-medium text-gray-900 dark:text-white">Villa Deïdo</div>
                                            <div className="text-xs text-gray-500 dark:text-gray-400">200m² • 150M FCFA</div>
                                        </div>
                                    </div>
                                    <div className="text-right">
                                        <div className="text-lg font-bold text-gray-900 dark:text-white">32</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">vues/jour</div>
                                        <div className="text-xs text-green-600 font-medium">3.8% conv.</div>
                                    </div>
                                </div>
                                
                                {/* Appartement 28 vues */}
                                <div className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                    <div className="flex items-center gap-3">
                                        <div className="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                                            <Building2 className="w-5 h-5 text-green-600 dark:text-green-400" />
                                        </div>
                                        <div>
                                            <div className="font-medium text-gray-900 dark:text-white">Appt. Bonamoussadi</div>
                                            <div className="text-xs text-gray-500 dark:text-gray-400">120m² • 85M FCFA</div>
                                        </div>
                                    </div>
                                    <div className="text-right">
                                        <div className="text-lg font-bold text-gray-900 dark:text-white">28</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">vues/jour</div>
                                        <div className="text-xs text-green-600 font-medium">4.2% conv.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* COLONNE DE DROITE */}
                    <div className="space-y-4">
                        {/* Donut portefeuille */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Répartition portefeuille</h3>
                            
                            {/* Donut simulé */}
                            <div className="relative w-48 h-48 mx-auto mb-4">
                                <div className="absolute inset-0 rounded-full bg-gradient-to-tr from-blue-500 via-green-500 to-purple-500"></div>
                                <div className="absolute inset-4 rounded-full bg-white dark:bg-gray-800 flex items-center justify-center">
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-gray-900 dark:text-white">12</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">biens</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div className="space-y-2 text-sm">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-2">
                                        <div className="w-3 h-3 bg-blue-500 rounded-full"></div>
                                        <span>Appartements</span>
                                    </div>
                                    <span className="font-medium">6 (50%)</span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-2">
                                        <div className="w-3 h-3 bg-green-500 rounded-full"></div>
                                        <span>Villas</span>
                                    </div>
                                    <span className="font-medium">4 (33%)</span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-2">
                                        <div className="w-3 h-3 bg-purple-500 rounded-full"></div>
                                        <span>Studios</span>
                                    </div>
                                    <span className="font-medium">2 (17%)</span>
                                </div>
                            </div>
                        </div>

                        {/* RÉSERVATIONS ACTIVES - Élément anxiogène mais important */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Réservations actives</h3>
                                <span className="bg-red-100 text-red-600 px-2 py-1 rounded-full text-xs font-medium">
                                    1 urgent
                                </span>
                            </div>
                            
                            {/* Villa 8h restantes - Barre presque pleine en rouge */}
                            <div className="space-y-3">
                                <div className="p-3 bg-red-50 dark:bg-red-900/20 rounded-lg border border-red-200 dark:border-red-800">
                                    <div className="flex items-center justify-between mb-2">
                                        <span className="font-medium text-gray-900 dark:text-white">Villa Deïdo</span>
                                        <span className="text-xs text-red-600 font-medium">8h restantes</span>
                                    </div>
                                    <div className="w-full bg-red-200 dark:bg-red-800 rounded-full h-2">
                                        <div className="bg-red-500 rounded-full h-2 w-11/12 animate-pulse"></div>
                                    </div>
                                    <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        <span>150M FCFA</span>
                                        <span>64h / 72h</span>
                                    </div>
                                </div>
                                
                                {/* Appartement 24h restantes */}
                                <div className="p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg border border-orange-200 dark:border-orange-800">
                                    <div className="flex items-center justify-between mb-2">
                                        <span className="font-medium text-gray-900 dark:text-white">Appt. Bonamoussadi</span>
                                        <span className="text-xs text-orange-600 font-medium">24h restantes</span>
                                    </div>
                                    <div className="w-full bg-orange-200 dark:bg-orange-800 rounded-full h-2">
                                        <div className="bg-orange-500 rounded-full h-2 w-2/3"></div>
                                    </div>
                                    <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        <span>85M FCFA</span>
                                        <span>48h / 72h</span>
                                    </div>
                                </div>
                                
                                {/* Studio 48h restantes */}
                                <div className="p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                                    <div className="flex items-center justify-between mb-2">
                                        <span className="font-medium text-gray-900 dark:text-white">Studio Bali</span>
                                        <span className="text-xs text-green-600 font-medium">48h restantes</span>
                                    </div>
                                    <div className="w-full bg-green-200 dark:bg-green-800 rounded-full h-2">
                                        <div className="bg-green-500 rounded-full h-2 w-1/3"></div>
                                    </div>
                                    <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        <span>35M FCFA</span>
                                        <span>24h / 72h</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* AGENDA DES VISITES */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex items-center justify-between mb-6">
                        <h3 className="text-xl font-semibold text-gray-900 dark:text-white">Agenda des visites</h3>
                        <button className="text-purple-600 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300 text-sm font-medium">
                            Voir tout
                        </button>
                    </div>
                    
                    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div className="text-center p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                            <div className="text-lg font-bold text-blue-600 dark:text-blue-400">Lun</div>
                            <div className="text-sm text-gray-600 dark:text-gray-400">14h00</div>
                            <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">Villa Deïdo</div>
                            <div className="text-xs text-green-600 font-medium mt-2">Confirmée</div>
                        </div>
                        
                        <div className="text-center p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg border border-gray-200 dark:border-gray-600">
                            <div className="text-lg font-bold text-gray-600 dark:text-gray-400">Mar</div>
                            <div className="text-sm text-gray-600 dark:text-gray-400">10h00</div>
                            <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">Appt. Bonamoussadi</div>
                            <div className="text-xs text-orange-600 font-medium mt-2">En attente</div>
                        </div>
                        
                        <div className="text-center p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                            <div className="text-lg font-bold text-green-600 dark:text-green-400">Mer</div>
                            <div className="text-sm text-gray-600 dark:text-gray-400">15h00</div>
                            <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">Studio Bali</div>
                            <div className="text-xs text-green-600 font-medium mt-2">Confirmée</div>
                        </div>
                        
                        <div className="text-center p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg border border-gray-200 dark:border-gray-600">
                            <div className="text-lg font-bold text-gray-600 dark:text-gray-400">Jeu</div>
                            <div className="text-sm text-gray-600 dark:text-gray-400">11h00</div>
                            <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">Villa Akwa</div>
                            <div className="text-xs text-blue-600 font-medium mt-2">À planifier</div>
                        </div>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    {/* BLOC IA - Suggestions actionnables */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between mb-4">
                            <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Suggestions IA</h3>
                            <Zap className="w-5 h-5 text-purple-600" />
                        </div>
                        
                        <div className="space-y-3">
                            <div className="flex items-center justify-between p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                <div className="flex items-center gap-3">
                                    <Target className="w-4 h-4 text-purple-600" />
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Estimation de prix</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Studio Bali sous-évalué de 12%</div>
                                    </div>
                                </div>
                                <button className="text-purple-600 hover:text-purple-700 text-sm font-medium">
                                    Appliquer
                                </button>
                            </div>
                            
                            <div className="flex items-center justify-between p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                                <div className="flex items-center gap-3">
                                    <FileText className="w-4 h-4 text-blue-600" />
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Description à approuver</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Villa Deïdo - IA optimisée</div>
                                    </div>
                                </div>
                                <button className="text-blue-600 hover:text-blue-700 text-sm font-medium">
                                    Voir
                                </button>
                            </div>
                            
                            <div className="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                                <div className="flex items-center gap-3">
                                    <AlertCircle className="w-4 h-4 text-orange-600" />
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Manque de photos</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Appt. Bonamoussadi - +5 photos suggérées</div>
                                    </div>
                                </div>
                                <button className="text-orange-600 hover:text-orange-700 text-sm font-medium">
                                    Ajouter
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* JAUGE UTILISATION PLAN - Incitation à upgrader */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between mb-4">
                            <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Utilisation du plan</h3>
                            <span className="bg-purple-100 text-purple-600 px-2 py-1 rounded-full text-xs font-medium">
                                Premium
                            </span>
                        </div>
                        
                        <div className="space-y-4">
                            <div>
                                <div className="flex justify-between text-sm mb-2">
                                    <span className="text-gray-600 dark:text-gray-400">Annonces</span>
                                    <span className="text-purple-600 font-medium">12/15</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                                    <div className="bg-purple-500 rounded-full h-3" style={{width: '80%'}}></div>
                                </div>
                            </div>
                            
                            <div>
                                <div className="flex justify-between text-sm mb-2">
                                    <span className="text-gray-600 dark:text-gray-400">Crédits boost</span>
                                    <span className="text-orange-600 font-medium">8/15</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                                    <div className="bg-orange-500 rounded-full h-3" style={{width: '53%'}}></div>
                                </div>
                            </div>
                            
                            <div className="pt-4 border-t border-gray-200 dark:border-gray-600">
                                <div className="flex items-center justify-between mb-3">
                                    <span className="text-sm text-gray-600 dark:text-gray-400">Prochaine facturation</span>
                                    <span className="text-sm font-medium text-gray-900 dark:text-white">15 Mars 2024</span>
                                </div>
                                <button className="w-full bg-gradient-to-r from-purple-600 to-emerald-600 text-white px-4 py-2 rounded-lg hover:from-purple-700 hover:to-emerald-700 transition-colors font-medium">
                                    Upgrader vers Business
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

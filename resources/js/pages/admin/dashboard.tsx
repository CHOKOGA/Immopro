import { Head } from '@inertiajs/react';
import { Building2, FileText, AlertTriangle, CheckCircle, DollarSign, Target, Zap, ArrowUp, UserCheck } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.dashboard,
    },
];

export default function AdminDashboard() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tableau de bord Admin - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* BANDEAU D'ALERTE - Uniquement si urgence réelle */}
                <div className="bg-gradient-to-r from-red-600 to-red-700 rounded-xl p-6 shadow-2xl border border-red-500/30">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-4">
                            <div className="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center animate-pulse">
                                <AlertTriangle className="w-6 h-6 text-white" />
                            </div>
                            <div>
                                <h2 className="text-xl font-bold text-white mb-1">ALERTE SYSTÈME : Anomalie critique détectée</h2>
                                <p className="text-red-100">5 dossiers bloqués, 12 transactions échouées. Intervention immédiate requise.</p>
                            </div>
                        </div>
                        <div className="flex items-center gap-3">
                            <span className="bg-white/20 text-white px-3 py-1 rounded-lg text-sm font-medium">
                                Depuis 45min
                            </span>
                            <button className="bg-white text-red-600 px-4 py-2 rounded-lg font-semibold hover:bg-red-50 transition-colors">
                                Voir les détails
                            </button>
                        </div>
                    </div>
                </div>

                {/* 4 KPIs - Questions du matin */}
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Revenus ce mois</p>
                                <p className="text-3xl font-bold text-gray-900 dark:text-white mt-1">€45.8K</p>
                                <p className="text-xs text-green-600 dark:text-green-400 mt-2 flex items-center gap-1">
                                    <ArrowUp className="w-3 h-3" />
                                    +22% vs mois dernier
                                </p>
                            </div>
                            <div className="w-12 h-12 bg-green-100 dark:bg-green-900/20 rounded-lg flex items-center justify-center">
                                <DollarSign className="w-6 h-6 text-green-600 dark:text-green-400" />
                            </div>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Commissions</p>
                                <p className="text-3xl font-bold text-gray-900 dark:text-white mt-1">€12.7K</p>
                                <p className="text-xs text-green-600 dark:text-green-400 mt-2 flex items-center gap-1">
                                    <ArrowUp className="w-3 h-3" />
                                    +18% vs mois dernier
                                </p>
                            </div>
                            <div className="w-12 h-12 bg-purple-100 dark:bg-purple-900/20 rounded-lg flex items-center justify-center">
                                <Target className="w-6 h-6 text-purple-600 dark:text-purple-400" />
                            </div>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Dossiers bloqués</p>
                                <p className="text-3xl font-bold text-red-600 dark:text-red-400 mt-1">5</p>
                                <p className="text-xs text-red-600 dark:text-red-400 mt-2 flex items-center gap-1">
                                    <ArrowUp className="w-3 h-3" />
                                    +3 depuis hier
                                </p>
                            </div>
                            <div className="w-12 h-12 bg-red-100 dark:bg-red-900/20 rounded-lg flex items-center justify-center">
                                <AlertTriangle className="w-6 h-6 text-red-600 dark:text-red-400" />
                            </div>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Biens actifs</p>
                                <p className="text-3xl font-bold text-gray-900 dark:text-white mt-1">348</p>
                                <p className="text-xs text-green-600 dark:text-green-400 mt-2 flex items-center gap-1">
                                    <ArrowUp className="w-3 h-3" />
                                    +45 ce mois
                                </p>
                            </div>
                            <div className="w-12 h-12 bg-blue-100 dark:bg-blue-900/20 rounded-lg flex items-center justify-center">
                                <Building2 className="w-6 h-6 text-blue-600 dark:text-blue-400" />
                            </div>
                        </div>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    {/* GRAPHIQUE REVENUS/COMMISSIONS - Information la plus riche */}
                    <div className="lg:col-span-2 space-y-4">
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-6">
                                <h3 className="text-xl font-semibold text-gray-900 dark:text-white">Revenus et Commissions</h3>
                                <div className="flex gap-2">
                                    <button className="px-3 py-1 bg-blue-600 text-white rounded-lg text-sm font-medium">7j</button>
                                    <button className="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded-lg text-sm font-medium hover:bg-gray-300 dark:hover:bg-gray-600">30j</button>
                                    <button className="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded-lg text-sm font-medium hover:bg-gray-300 dark:hover:bg-gray-600">90j</button>
                                </div>
                            </div>
                            
                            {/* Graphique simulé */}
                            <div className="space-y-4">
                                <div className="flex items-center gap-4 text-sm">
                                    <div className="flex items-center gap-2">
                                        <div className="w-3 h-3 bg-blue-500 rounded-full"></div>
                                        <span>Volume</span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <div className="w-3 h-3 bg-green-500 rounded-full"></div>
                                        <span>Commissions</span>
                                    </div>
                                </div>
                                
                                {/* Barres doubles simulées */}
                                <div className="space-y-3">
                                    {[
                                        { day: 'Lun', blueWidth: '75%', greenWidth: '25%' },
                                        { day: 'Mar', blueWidth: '80%', greenWidth: '30%' },
                                        { day: 'Mer', blueWidth: '70%', greenWidth: '35%' },
                                        { day: 'Jeu', blueWidth: '85%', greenWidth: '28%' },
                                        { day: 'Ven', blueWidth: '90%', greenWidth: '32%' },
                                        { day: 'Sam', blueWidth: '65%', greenWidth: '22%' },
                                        { day: 'Dim', blueWidth: '60%', greenWidth: '20%' }
                                    ].map((item) => (
                                        <div key={item.day} className="flex items-center gap-3">
                                            <span className="text-sm text-gray-600 dark:text-gray-400 w-8">{item.day}</span>
                                            <div className="flex-1 flex gap-1">
                                                <div 
                                                    className="bg-blue-500 rounded h-6" 
                                                    style={{width: item.blueWidth}}
                                                ></div>
                                                <div 
                                                    className="bg-green-500 rounded h-6" 
                                                    style={{width: item.greenWidth}}
                                                ></div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>

                        {/* COLONNE SLA - Zone d'action quotidienne */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-6">
                                <h3 className="text-xl font-semibold text-gray-900 dark:text-white">SLA des dossiers</h3>
                                <span className="text-sm text-gray-500 dark:text-gray-400">24h deadline</span>
                            </div>
                            
                            <div className="space-y-3">
                                {/* Dossier SLA 1 - Urgent */}
                                <div className="flex items-center gap-4">
                                    <div className="flex-1">
                                        <div className="flex items-center justify-between mb-1">
                                            <span className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0142</span>
                                            <span className="text-xs text-red-600 font-medium">2h 15min restants</span>
                                        </div>
                                        <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                            <div className="bg-red-500 rounded-full h-2 w-11/12"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                {/* Dossier SLA 2 - Alerte */}
                                <div className="flex items-center gap-4">
                                    <div className="flex-1">
                                        <div className="flex items-center justify-between mb-1">
                                            <span className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0141</span>
                                            <span className="text-xs text-orange-600 font-medium">8h 45min restants</span>
                                        </div>
                                        <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                            <div className="bg-orange-500 rounded-full h-2 w-3/4"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                {/* Dossier SLA 3 - Sécurisé */}
                                <div className="flex items-center gap-4">
                                    <div className="flex-1">
                                        <div className="flex items-center justify-between mb-1">
                                            <span className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0140</span>
                                            <span className="text-xs text-green-600 font-medium">18h 30min restants</span>
                                        </div>
                                        <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                            <div className="bg-green-500 rounded-full h-2 w-1/4"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                {/* Dossier SLA 4 - Sécurisé */}
                                <div className="flex items-center gap-4">
                                    <div className="flex-1">
                                        <div className="flex items-center justify-between mb-1">
                                            <span className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0139</span>
                                            <span className="text-xs text-green-600 font-medium">22h 10min restants</span>
                                        </div>
                                        <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                            <div className="bg-green-500 rounded-full h-2 w-1/6"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* SURVEILLANCE SECONDAIRE */}
                    <div className="space-y-4">
                        {/* Transactions récentes */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Transactions</h3>
                                <span className="text-xs text-red-600 bg-red-100 dark:bg-red-900/20 px-2 py-1 rounded-full">2 échecs</span>
                            </div>
                            
                            <div className="space-y-3">
                                <div className="flex items-center justify-between p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Paiement échoué</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">DOSSIER-2024-0138 • Il y a 5min</div>
                                    </div>
                                    <AlertTriangle className="w-4 h-4 text-red-600" />
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Paiement réussi</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">DOSSIER-2024-0137 • Il y a 15min</div>
                                    </div>
                                    <CheckCircle className="w-4 h-4 text-green-600" />
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Paiement échoué</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">DOSSIER-2024-0136 • Il y a 1h</div>
                                    </div>
                                    <AlertTriangle className="w-4 h-4 text-red-600" />
                                </div>
                            </div>
                        </div>

                        {/* Nouveaux utilisateurs */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Nouveaux utilisateurs</h3>
                                <span className="text-xs text-orange-600 bg-orange-100 dark:bg-orange-900/20 px-2 py-1 rounded-full">3 KYC</span>
                            </div>
                            
                            <div className="space-y-3">
                                <div className="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">KYC en attente</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">jean.dupont@email.com • Il y a 30min</div>
                                    </div>
                                    <UserCheck className="w-4 h-4 text-orange-600" />
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Vérifié</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">marie.martin@email.com • Il y a 2h</div>
                                    </div>
                                    <CheckCircle className="w-4 h-4 text-green-600" />
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">KYC en attente</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">pierre.bernard@email.com • Il y a 3h</div>
                                    </div>
                                    <UserCheck className="w-4 h-4 text-orange-600" />
                                </div>
                            </div>
                        </div>

                        {/* Alertes IA */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Alertes IA</h3>
                                <span className="text-xs text-purple-600 bg-purple-100 dark:bg-purple-900/20 px-2 py-1 rounded-full">4</span>
                            </div>
                            
                            <div className="space-y-3">
                                <div className="flex items-center justify-between p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Prix suspect</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Villa Deïdo • -30% du marché</div>
                                    </div>
                                    <Zap className="w-4 h-4 text-purple-600" />
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Document suspect</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">DOSSIER-2024-0135</div>
                                    </div>
                                    <FileText className="w-4 h-4 text-purple-600" />
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                    <div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">Doublon détecté</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">2 annonces similaires</div>
                                    </div>
                                    <Target className="w-4 h-4 text-purple-600" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

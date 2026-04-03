import { Head } from '@inertiajs/react';
import { AlertTriangle, FileText, CheckCircle, XCircle, Timer, Target } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.dashboard,
    },
];

export default function LegalAdvisorDashboard() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tableau de bord Conseiller Juridique - ImmoPro" />
            
            <div className="flex h-full flex-1 flex-col gap-6 p-6">
                {/* BANDEAU D'ALERTE CRITIQUE - Non-négociable */}
                <div className="bg-gradient-to-r from-red-600 to-red-700 rounded-xl p-6 shadow-2xl border border-red-500/30">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-4">
                            <div className="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center animate-pulse">
                                <AlertTriangle className="w-6 h-6 text-white" />
                            </div>
                            <div>
                                <h2 className="text-xl font-bold text-white mb-1">ALERTE CRITIQUE : SLA dépassé</h2>
                                <p className="text-red-100">2 dossiers ont dépassé le SLA de 24h. L'admin a été notifié.</p>
                            </div>
                        </div>
                        <div className="flex items-center gap-3">
                            <span className="bg-white/20 text-white px-3 py-1 rounded-lg text-sm font-medium">
                                Depuis 2h 15min
                            </span>
                            <button className="bg-white text-red-600 px-4 py-2 rounded-lg font-semibold hover:bg-red-50 transition-colors">
                                Voir les dossiers
                            </button>
                        </div>
                    </div>
                </div>

                {/* KPIs - La "fiche de paie" qualitative */}
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Dossiers en attente</p>
                                <p className="text-3xl font-bold text-red-600 dark:text-red-400 mt-1">24</p>
                                <p className="text-xs text-red-600 dark:text-red-400 mt-2">-12% vs hier</p>
                            </div>
                            <div className="w-12 h-12 bg-red-100 dark:bg-red-900/20 rounded-lg flex items-center justify-center">
                                <FileText className="w-6 h-6 text-red-600 dark:text-red-400" />
                            </div>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Traités ce mois</p>
                                <p className="text-3xl font-bold text-green-600 dark:text-green-400 mt-1">142</p>
                                <p className="text-xs text-green-600 dark:text-green-400 mt-2">+28% vs mois dernier</p>
                            </div>
                            <div className="w-12 h-12 bg-green-100 dark:bg-green-900/20 rounded-lg flex items-center justify-center">
                                <CheckCircle className="w-6 h-6 text-green-600 dark:text-green-400" />
                            </div>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Délai moyen</p>
                                <p className="text-3xl font-bold text-blue-600 dark:text-blue-400 mt-1">11h 14m</p>
                                <p className="text-xs text-green-600 dark:text-green-400 mt-2">Objectif: 18h ✅</p>
                            </div>
                            <div className="w-12 h-12 bg-blue-100 dark:bg-blue-900/20 rounded-lg flex items-center justify-center">
                                <Timer className="w-6 h-6 text-blue-600 dark:text-blue-400" />
                            </div>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Taux d'approbation</p>
                                <p className="text-3xl font-bold text-purple-600 dark:text-purple-400 mt-1">85%</p>
                                <p className="text-xs text-green-600 dark:text-green-400 mt-2">+5% vs mois dernier</p>
                            </div>
                            <div className="w-12 h-12 bg-purple-100 dark:bg-purple-900/20 rounded-lg flex items-center justify-center">
                                <Target className="w-6 h-6 text-purple-600 dark:text-purple-400" />
                            </div>
                        </div>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    {/* FILE DE DOSSIERS - Cœur du workflow */}
                    <div className="lg:col-span-2 space-y-4">
                        <div className="flex items-center justify-between">
                            <h3 className="text-xl font-semibold text-gray-900 dark:text-white">File de dossiers</h3>
                            <div className="flex items-center gap-2">
                                <button className="text-sm text-gray-500 dark:text-gray-400">Trier par priorité</button>
                                <div className="flex gap-1">
                                    <span className="w-2 h-2 bg-red-500 rounded-full"></span>
                                    <span className="w-2 h-2 bg-orange-500 rounded-full"></span>
                                    <span className="w-2 h-2 bg-green-500 rounded-full"></span>
                                </div>
                            </div>
                        </div>
                        
                        {/* Dossier 1 - Urgence rouge */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border-l-4 border-red-500">
                            <div className="flex items-center justify-between mb-4">
                                <div className="flex items-center gap-4">
                                    <div className="w-12 h-12 bg-red-100 dark:bg-red-900/20 rounded-lg flex items-center justify-center">
                                        <FileText className="w-6 h-6 text-red-600 dark:text-red-400" />
                                    </div>
                                    <div>
                                        <h4 className="font-semibold text-gray-900 dark:text-white">DOSSIER-2024-0142</h4>
                                        <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                                            <span>Villa Deïdo - Vente</span>
                                            <span>•</span>
                                            <span className="text-red-600 font-medium">SLA dépassé</span>
                                        </div>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className="bg-red-100 text-red-600 px-2 py-1 rounded-lg text-xs font-semibold">
                                        Priorité MAX
                                    </span>
                                </div>
                            </div>
                            
                            {/* Barre SLA critique */}
                            <div className="mb-4">
                                <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                                    <span>SLA</span>
                                    <span className="text-red-600 font-medium">26h 15min / 24h</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                    <div className="bg-red-500 rounded-full h-2 w-full"></div>
                                </div>
                            </div>
                            
                            {/* Boutons d'action directs */}
                            <div className="flex gap-2">
                                <button className="flex-1 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors text-sm font-medium">
                                    Approuver
                                </button>
                                <button className="flex-1 bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition-colors text-sm font-medium">
                                    Révision
                                </button>
                                <button className="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors text-sm font-medium">
                                    Rejeter
                                </button>
                            </div>
                        </div>

                        {/* Dossier 2 - Alerte orange */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border-l-4 border-orange-500">
                            <div className="flex items-center justify-between mb-4">
                                <div className="flex items-center gap-4">
                                    <div className="w-12 h-12 bg-orange-100 dark:bg-orange-900/20 rounded-lg flex items-center justify-center">
                                        <FileText className="w-6 h-6 text-orange-600 dark:text-orange-400" />
                                    </div>
                                    <div>
                                        <h4 className="font-semibold text-gray-900 dark:text-white">DOSSIER-2024-0141</h4>
                                        <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                                            <span>Appt. Bonamoussadi - Location</span>
                                            <span>•</span>
                                            <span className="text-orange-600 font-medium">SLA alerte</span>
                                        </div>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className="bg-orange-100 text-orange-600 px-2 py-1 rounded-lg text-xs font-semibold">
                                        Priorité HAUTE
                                    </span>
                                </div>
                            </div>
                            
                            {/* Barre SLA alerte */}
                            <div className="mb-4">
                                <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                                    <span>SLA</span>
                                    <span className="text-orange-600 font-medium">18h 45min / 24h</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                    <div className="bg-orange-500 rounded-full h-2 w-4/5"></div>
                                </div>
                            </div>
                            
                            {/* Boutons d'action directs */}
                            <div className="flex gap-2">
                                <button className="flex-1 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors text-sm font-medium">
                                    Approuver
                                </button>
                                <button className="flex-1 bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition-colors text-sm font-medium">
                                    Révision
                                </button>
                                <button className="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors text-sm font-medium">
                                    Rejeter
                                </button>
                            </div>
                        </div>

                        {/* Dossier 3 - Normal */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border-l-4 border-green-500">
                            <div className="flex items-center justify-between mb-4">
                                <div className="flex items-center gap-4">
                                    <div className="w-12 h-12 bg-green-100 dark:bg-green-900/20 rounded-lg flex items-center justify-center">
                                        <FileText className="w-6 h-6 text-green-600 dark:text-green-400" />
                                    </div>
                                    <div>
                                        <h4 className="font-semibold text-gray-900 dark:text-white">DOSSIER-2024-0140</h4>
                                        <div className="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                                            <span>Studio Bessengué - Vente</span>
                                            <span>•</span>
                                            <span className="text-green-600 font-medium">SLA OK</span>
                                        </div>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className="bg-green-100 text-green-600 px-2 py-1 rounded-lg text-xs font-semibold">
                                        Priorité NORMALE
                                    </span>
                                </div>
                            </div>
                            
                            {/* Barre SLA sécurisé */}
                            <div className="mb-4">
                                <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                                    <span>SLA</span>
                                    <span className="text-green-600 font-medium">6h 30min / 24h</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                    <div className="bg-green-500 rounded-full h-2 w-1/4"></div>
                                </div>
                            </div>
                            
                            {/* Boutons d'action directs */}
                            <div className="flex gap-2">
                                <button className="flex-1 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors text-sm font-medium">
                                    Approuver
                                </button>
                                <button className="flex-1 bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition-colors text-sm font-medium">
                                    Révision
                                </button>
                                <button className="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors text-sm font-medium">
                                    Rejeter
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* PANNEAU DE DROITE - Workflow détaillé */}
                    <div className="space-y-4">
                        {/* Dossier ouvert */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Dossier ouvert</h3>
                                <span className="bg-blue-100 text-blue-600 px-2 py-1 rounded-lg text-xs font-semibold">
                                    DOSSIER-2024-0142
                                </span>
                            </div>
                            
                            {/* Documents avec statuts */}
                            <div className="space-y-3 mb-4">
                                <div className="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <div className="flex items-center gap-3">
                                        <CheckCircle className="w-4 h-4 text-green-600" />
                                        <span className="text-sm font-medium text-gray-900 dark:text-white">Titre foncier</span>
                                    </div>
                                    <span className="text-xs text-green-600 font-medium">Valide</span>
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <div className="flex items-center gap-3">
                                        <CheckCircle className="w-4 h-4 text-green-600" />
                                        <span className="text-sm font-medium text-gray-900 dark:text-white">Acte de propriété</span>
                                    </div>
                                    <span className="text-xs text-green-600 font-medium">Valide</span>
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                                    <div className="flex items-center gap-3">
                                        <AlertTriangle className="w-4 h-4 text-orange-600" />
                                        <span className="text-sm font-medium text-gray-900 dark:text-white">Diagnostic immobilier</span>
                                    </div>
                                    <span className="text-xs text-orange-600 font-medium">À vérifier</span>
                                </div>
                                
                                <div className="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                                    <div className="flex items-center gap-3">
                                        <AlertTriangle className="w-4 h-4 text-orange-600" />
                                        <span className="text-sm font-medium text-gray-900 dark:text-white">Certificat de conformité</span>
                                    </div>
                                    <span className="text-xs text-orange-600 font-medium">À vérifier</span>
                                </div>
                            </div>
                            
                            {/* Checklist juridique */}
                            <div className="space-y-3">
                                <div className="flex items-center justify-between">
                                    <span className="text-sm font-medium text-gray-900 dark:text-white">Checklist juridique</span>
                                    <span className="text-sm text-gray-500 dark:text-gray-400">14/18 points</span>
                                </div>
                                <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                                    <div className="bg-blue-600 rounded-full h-3" style={{width: '78%'}}></div>
                                </div>
                                <div className="text-xs text-gray-500 dark:text-gray-400">
                                    4 points restants avant validation
                                </div>
                            </div>
                        </div>

                        {/* Performance du mois */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Performance du mois</h3>
                            
                            <div className="space-y-3">
                                <div>
                                    <div className="flex justify-between text-sm mb-1">
                                        <span className="text-gray-600 dark:text-gray-400">Dossiers traités</span>
                                        <span className="text-green-600 font-medium">142</span>
                                    </div>
                                    <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <div className="bg-green-500 rounded-full h-2 w-4/5"></div>
                                    </div>
                                </div>
                                
                                <div>
                                    <div className="flex justify-between text-sm mb-1">
                                        <span className="text-gray-600 dark:text-gray-400">Délai moyen</span>
                                        <span className="text-green-600 font-medium">11h 14m</span>
                                    </div>
                                    <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <div className="bg-green-500 rounded-full h-2 w-3/5"></div>
                                    </div>
                                </div>
                                
                                <div>
                                    <div className="flex justify-between text-sm mb-1">
                                        <span className="text-gray-600 dark:text-gray-400">Taux d'approbation</span>
                                        <span className="text-green-600 font-medium">85%</span>
                                    </div>
                                    <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <div className="bg-green-500 rounded-full h-2 w-5/6"></div>
                                    </div>
                                </div>
                                
                                <div>
                                    <div className="flex justify-between text-sm mb-1">
                                        <span className="text-gray-600 dark:text-gray-400">SLA respecté</span>
                                        <span className="text-red-600 font-medium">78%</span>
                                    </div>
                                    <div className="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <div className="bg-red-500 rounded-full h-2 w-3/4"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Historique récent */}
                        <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                            <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Historique récent</h3>
                            
                            <div className="space-y-3">
                                <div className="flex items-center gap-3 p-2">
                                    <div className="w-2 h-2 bg-green-500 rounded-full"></div>
                                    <div className="flex-1">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0139</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Approuvé • Il y a 15min</div>
                                    </div>
                                </div>
                                
                                <div className="flex items-center gap-3 p-2">
                                    <div className="w-2 h-2 bg-orange-500 rounded-full"></div>
                                    <div className="flex-1">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0138</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Révision • Il y a 1h</div>
                                    </div>
                                </div>
                                
                                <div className="flex items-center gap-3 p-2">
                                    <div className="w-2 h-2 bg-green-500 rounded-full"></div>
                                    <div className="flex-1">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0137</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Approuvé • Il y a 2h</div>
                                    </div>
                                </div>
                                
                                <div className="flex items-center gap-3 p-2">
                                    <div className="w-2 h-2 bg-red-500 rounded-full"></div>
                                    <div className="flex-1">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0136</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Rejeté • Il y a 3h</div>
                                    </div>
                                </div>
                                
                                <div className="flex items-center gap-3 p-2">
                                    <div className="w-2 h-2 bg-green-500 rounded-full"></div>
                                    <div className="flex-1">
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">DOSSIER-2024-0135</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400">Approuvé • Il y a 4h</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* DÉCISION RAPIDE - Sans quitter le dashboard */}
                <div className="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl p-6 text-white">
                    <div className="flex items-center justify-between mb-4">
                        <h3 className="text-xl font-semibold">Décision rapide</h3>
                        <span className="bg-white/20 px-3 py-1 rounded-lg text-sm font-medium">
                            DOSSIER-2024-0142
                        </span>
                    </div>
                    
                    <div className="grid gap-6 lg:grid-cols-2">
                        <div>
                            <label className="block text-sm font-medium mb-2">Votre avis</label>
                            <textarea 
                                className="w-full p-3 bg-white/20 backdrop-blur-sm border border-white/30 rounded-lg text-white placeholder-white/70 focus:outline-none focus:ring-2 focus:ring-white/50"
                                rows={3}
                                placeholder="Commentaires sur le dossier..."
                            />
                        </div>
                        
                        <div className="flex flex-col justify-center">
                            <p className="text-sm mb-4 opacity-90">Prenez une décision immédiate</p>
                            <div className="grid grid-cols-3 gap-3">
                                <button className="bg-green-500 text-white px-4 py-3 rounded-lg hover:bg-green-600 transition-colors font-medium flex items-center justify-center gap-2">
                                    <CheckCircle className="w-4 h-4" />
                                    Approuver
                                </button>
                                <button className="bg-orange-500 text-white px-4 py-3 rounded-lg hover:bg-orange-600 transition-colors font-medium flex items-center justify-center gap-2">
                                    <AlertTriangle className="w-4 h-4" />
                                    Révision
                                </button>
                                <button className="bg-red-500 text-white px-4 py-3 rounded-lg hover:bg-red-600 transition-colors font-medium flex items-center justify-center gap-2">
                                    <XCircle className="w-4 h-4" />
                                    Rejeter
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

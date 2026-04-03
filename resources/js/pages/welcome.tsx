import { Head, Link, usePage } from '@inertiajs/react';
import ImmoProLogo from '@/components/immo-pro-logo';
import ImmoProLogoIcon from '@/components/immo-pro-logo-icon';
import routes from '@/routes';

export default function Welcome({
    canRegister = true,
}: {
    canRegister?: boolean;
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="ImmoPro - Votre partenaire immobilier de confiance">
                <link rel="preconnect" href="https://fonts.bunny.net" />
                <link
                    href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800"
                    rel="stylesheet"
                />
            </Head>
            
            <div className="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">
                {/* Background pattern */}
                <div className="absolute inset-0 bg-grid-black/[0.02] dark:bg-grid-white/[0.02]" />
                
                {/* Navigation */}
                <header className="relative z-10">
                    <nav className="container mx-auto px-6 py-6">
                        <div className="flex items-center justify-between">
                            {/* Logo */}
                            <div className="flex items-center gap-3">
                                <ImmoProLogo />
                            </div>
                            
                            {/* Navigation links */}
                            <div className="hidden md:flex items-center gap-8">
                                <a href="#features" className="text-gray-600 hover:text-blue-600 dark:text-gray-300 dark:hover:text-blue-400 transition-colors">
                                    Fonctionnalités
                                </a>
                                <a href="#modules" className="text-gray-600 hover:text-blue-600 dark:text-gray-300 dark:hover:text-blue-400 transition-colors">
                                    Modules
                                </a>
                                <a href="#pricing" className="text-gray-600 hover:text-blue-600 dark:text-gray-300 dark:hover:text-blue-400 transition-colors">
                                    Tarifs
                                </a>
                                <a href="#contact" className="text-gray-600 hover:text-blue-600 dark:text-gray-300 dark:hover:text-blue-400 transition-colors">
                                    Contact
                                </a>
                            </div>
                            
                            {/* Auth buttons */}
                            <div className="flex items-center gap-4">
                                {auth.user ? (
                                    <Link
                                        href={routes.dashboard}
                                        className="inline-flex items-center rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-2.5 text-sm font-medium text-white shadow-lg shadow-blue-500/25 transition-all duration-300 hover:from-blue-700 hover:to-indigo-700 hover:shadow-blue-500/35"
                                    >
                                        Tableau de bord
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href={routes.login}
                                            className="inline-flex items-center rounded-lg border border-gray-300 bg-white/50 backdrop-blur-sm px-6 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition-all duration-300 hover:border-blue-500 hover:bg-white hover:shadow-blue-500/10 dark:border-gray-600 dark:bg-gray-800/50 dark:text-gray-300 dark:hover:border-blue-400 dark:hover:bg-gray-800"
                                        >
                                            Connexion
                                        </Link>
                                        {canRegister && (
                                            <Link
                                                href={routes.register}
                                                className="inline-flex items-center rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-2.5 text-sm font-medium text-white shadow-lg shadow-blue-500/25 transition-all duration-300 hover:from-blue-700 hover:to-indigo-700 hover:shadow-blue-500/35"
                                            >
                                                S'inscrire
                                            </Link>
                                        )}
                                    </>
                                )}
                            </div>
                        </div>
                    </nav>
                </header>

                {/* Hero Section */}
                <section className="relative z-10 container mx-auto px-6 py-20 lg:py-32">
                    <div className="grid lg:grid-cols-2 gap-12 items-center">
                        {/* Content */}
                        <div className="text-center lg:text-left">
                            <div className="inline-flex items-center gap-2 bg-blue-100 dark:bg-blue-900/20 rounded-full px-4 py-2 mb-6">
                                <span className="relative flex h-2 w-2">
                                    <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                                    <span className="relative inline-flex rounded-full h-2 w-2 bg-blue-500"></span>
                                </span>
                                <span className="text-sm font-medium text-blue-700 dark:text-blue-300">
                                    Nouvelle plateforme immobilière
                                </span>
                            </div>
                            
                            <h1 className="text-4xl lg:text-6xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent mb-6">
                                La plateforme immobilière
                                <br />
                                <span className="text-blue-500">du futur</span>
                            </h1>
                            
                            <p className="text-xl text-gray-600 dark:text-gray-300 mb-8 leading-relaxed">
                                Gérez vos propriétés, documents et transactions en toute simplicité avec notre solution tout-en-un. 
                                Puissante, intuitive et professionnelle.
                            </p>
                            
                            <div className="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                                {auth.user ? (
                                    <Link
                                        href={routes.dashboard}
                                        className="inline-flex items-center justify-center rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-8 py-4 text-lg font-medium text-white shadow-lg shadow-blue-500/25 transition-all duration-300 hover:from-blue-700 hover:to-indigo-700 hover:shadow-blue-500/35 transform hover:scale-[1.02]"
                                    >
                                        Accéder au tableau de bord
                                        <svg className="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                        </svg>
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href={routes.register}
                                            className="inline-flex items-center justify-center rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-8 py-4 text-lg font-medium text-white shadow-lg shadow-blue-500/25 transition-all duration-300 hover:from-blue-700 hover:to-indigo-700 hover:shadow-blue-500/35 transform hover:scale-[1.02]"
                                        >
                                            Commencer gratuitement
                                            <svg className="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </Link>
                                        <Link
                                            href="#features"
                                            className="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white/50 backdrop-blur-sm px-8 py-4 text-lg font-medium text-gray-700 shadow-sm transition-all duration-300 hover:border-blue-500 hover:bg-white hover:shadow-blue-500/10 dark:border-gray-600 dark:bg-gray-800/50 dark:text-gray-300 dark:hover:border-blue-400 dark:hover:bg-gray-800"
                                        >
                                            En savoir plus
                                        </Link>
                                    </>
                                )}
                            </div>
                            
                            {/* Stats */}
                            <div className="grid grid-cols-3 gap-8 mt-12">
                                <div>
                                    <div className="text-3xl font-bold text-blue-600 dark:text-blue-400">500+</div>
                                    <div className="text-sm text-gray-600 dark:text-gray-400">Propriétés gérées</div>
                                </div>
                                <div>
                                    <div className="text-3xl font-bold text-blue-600 dark:text-blue-400">98%</div>
                                    <div className="text-sm text-gray-600 dark:text-gray-400">Satisfaction client</div>
                                </div>
                                <div>
                                    <div className="text-3xl font-bold text-blue-600 dark:text-blue-400">24/7</div>
                                    <div className="text-sm text-gray-600 dark:text-gray-400">Support disponible</div>
                                </div>
                            </div>
                        </div>
                        
                        {/* Hero Image */}
                        <div className="relative">
                            <div className="relative bg-white/80 backdrop-blur-sm dark:bg-gray-800/80 rounded-2xl shadow-2xl shadow-blue-500/10 p-8">
                                <div className="grid grid-cols-2 gap-4">
                                    <div className="space-y-4">
                                        <div className="bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-xl p-4">
                                            <div className="flex items-center gap-3 mb-2">
                                                <div className="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center">
                                                    <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1H9m0 0V6a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                                    </svg>
                                                </div>
                                                <span className="font-medium text-gray-900 dark:text-white">Propriétés</span>
                                            </div>
                                            <div className="text-sm text-gray-600 dark:text-gray-400">Gérez votre portefeuille</div>
                                        </div>
                                        <div className="bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 rounded-xl p-4">
                                            <div className="flex items-center gap-3 mb-2">
                                                <div className="w-8 h-8 bg-green-500 rounded-lg flex items-center justify-center">
                                                    <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                    </svg>
                                                </div>
                                                <span className="font-medium text-gray-900 dark:text-white">Documents</span>
                                            </div>
                                            <div className="text-sm text-gray-600 dark:text-gray-400">Workflow numérique</div>
                                        </div>
                                    </div>
                                    <div className="space-y-4">
                                        <div className="bg-gradient-to-br from-purple-50 to-pink-50 dark:from-purple-900/20 dark:to-pink-900/20 rounded-xl p-4">
                                            <div className="flex items-center gap-3 mb-2">
                                                <div className="w-8 h-8 bg-purple-500 rounded-lg flex items-center justify-center">
                                                    <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                </div>
                                                <span className="font-medium text-gray-900 dark:text-white">Analytics</span>
                                            </div>
                                            <div className="text-sm text-gray-600 dark:text-gray-400">Statistiques en temps réel</div>
                                        </div>
                                        <div className="bg-gradient-to-br from-orange-50 to-red-50 dark:from-orange-900/20 dark:to-red-900/20 rounded-xl p-4">
                                            <div className="flex items-center gap-3 mb-2">
                                                <div className="w-8 h-8 bg-orange-500 rounded-lg flex items-center justify-center">
                                                    <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                                    </svg>
                                                </div>
                                                <span className="font-medium text-gray-900 dark:text-white">Réservations</span>
                                            </div>
                                            <div className="text-sm text-gray-600 dark:text-gray-400">Calendrier intelligent</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Features Section */}
                <section id="features" className="relative z-10 py-20">
                    <div className="container mx-auto px-6">
                        <div className="text-center mb-16">
                            <h2 className="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent mb-4">
                                Fonctionnalités puissantes
                            </h2>
                            <p className="text-xl text-gray-600 dark:text-gray-300 max-w-3xl mx-auto">
                                Tout ce dont vous avez besoin pour gérer votre activité immobilière efficacement
                            </p>
                        </div>
                        
                        <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                            <div className="bg-white/80 backdrop-blur-sm dark:bg-gray-800/80 rounded-2xl p-8 shadow-lg hover:shadow-xl transition-shadow">
                                <div className="w-12 h-12 bg-blue-100 dark:bg-blue-900/20 rounded-lg flex items-center justify-center mb-6">
                                    <svg className="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                </div>
                                <h3 className="text-xl font-semibold text-gray-900 dark:text-white mb-4">
                                    Interface moderne
                                </h3>
                                <p className="text-gray-600 dark:text-gray-300">
                                    Design intuitif et responsive qui s'adapte à tous vos appareils
                                </p>
                            </div>
                            
                            <div className="bg-white/80 backdrop-blur-sm dark:bg-gray-800/80 rounded-2xl p-8 shadow-lg hover:shadow-xl transition-shadow">
                                <div className="w-12 h-12 bg-green-100 dark:bg-green-900/20 rounded-lg flex items-center justify-center mb-6">
                                    <svg className="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <h3 className="text-xl font-semibold text-gray-900 dark:text-white mb-4">
                                    Sécurité maximale
                                </h3>
                                <p className="text-gray-600 dark:text-gray-300">
                                    Protection des données et authentification à plusieurs facteurs
                                </p>
                            </div>
                            
                            <div className="bg-white/80 backdrop-blur-sm dark:bg-gray-800/80 rounded-2xl p-8 shadow-lg hover:shadow-xl transition-shadow">
                                <div className="w-12 h-12 bg-purple-100 dark:bg-purple-900/20 rounded-lg flex items-center justify-center mb-6">
                                    <svg className="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                    </svg>
                                </div>
                                <h3 className="text-xl font-semibold text-gray-900 dark:text-white mb-4">
                                    Analytics avancés
                                </h3>
                                <p className="text-gray-600 dark:text-gray-300">
                                    Statistiques détaillées et rapports personnalisés
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Modules Section */}
                <section id="modules" className="relative z-10 py-20 bg-white/50 dark:bg-gray-800/50 backdrop-blur-sm">
                    <div className="container mx-auto px-6">
                        <div className="text-center mb-16">
                            <h2 className="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent mb-4">
                                9 Modules spécialisés
                            </h2>
                            <p className="text-xl text-gray-600 dark:text-gray-300 max-w-3xl mx-auto">
                                Une solution complète pour tous les aspects de votre activité immobilière
                            </p>
                        </div>
                        
                        <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                            {[
                                { name: 'Propriétés', icon: '🏠', color: 'blue' },
                                { name: 'Documents', icon: '📄', color: 'green' },
                                { name: 'Workflow', icon: '⚖️', color: 'purple' },
                                { name: 'Réservations', icon: '📅', color: 'orange' },
                                { name: 'Paiements', icon: '💳', color: 'red' },
                                { name: 'Analytics', icon: '📊', color: 'indigo' },
                                { name: 'IA', icon: '🤖', color: 'pink' },
                                { name: 'SaaS', icon: '💼', color: 'yellow' },
                                { name: 'Auth', icon: '🔐', color: 'gray' },
                            ].map((module, index) => (
                                <div key={index} className="bg-white dark:bg-gray-800 rounded-xl p-6 text-center hover:shadow-lg transition-shadow">
                                    <div className="text-3xl mb-3">{module.icon}</div>
                                    <h3 className="font-medium text-gray-900 dark:text-white">{module.name}</h3>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* CTA Section */}
                <section className="relative z-10 py-20">
                    <div className="container mx-auto px-6">
                        <div className="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-3xl p-12 text-center text-white">
                            <h2 className="text-3xl lg:text-4xl font-bold mb-6">
                                Prêt à transformer votre activité ?
                            </h2>
                            <p className="text-xl mb-8 text-blue-100">
                                Rejoignez des centaines de professionnels qui font confiance à ImmoPro
                            </p>
                            {auth.user ? (
                                <Link
                                    href={routes.dashboard}
                                    className="inline-flex items-center justify-center rounded-lg bg-white text-blue-600 px-8 py-4 text-lg font-medium shadow-lg transition-all duration-300 hover:shadow-xl transform hover:scale-[1.02]"
                                >
                                    Accéder au tableau de bord
                                    <svg className="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </Link>
                            ) : (
                                <Link
                                    href={routes.register}
                                    className="inline-flex items-center justify-center rounded-lg bg-white text-blue-600 px-8 py-4 text-lg font-medium shadow-lg transition-all duration-300 hover:shadow-xl transform hover:scale-[1.02]"
                                >
                                    Commencer gratuitement
                                    <svg className="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </Link>
                            )}
                        </div>
                    </div>
                </section>

                {/* Footer */}
                <footer className="relative z-10 py-12 border-t border-gray-200 dark:border-gray-700">
                    <div className="container mx-auto px-6">
                        <div className="grid md:grid-cols-4 gap-8">
                            <div>
                                <div className="flex items-center gap-2 mb-4">
                                    <ImmoProLogoIcon className="size-8" />
                                    <span className="text-xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                                        ImmoPro
                                    </span>
                                </div>
                                <p className="text-gray-600 dark:text-gray-400">
                                    Votre partenaire immobilier de confiance
                                </p>
                            </div>
                            
                            <div>
                                <h4 className="font-semibold text-gray-900 dark:text-white mb-4">Produit</h4>
                                <ul className="space-y-2 text-gray-600 dark:text-gray-400">
                                    <li><a href="#features" className="hover:text-blue-600 dark:hover:text-blue-400">Fonctionnalités</a></li>
                                    <li><a href="#modules" className="hover:text-blue-600 dark:hover:text-blue-400">Modules</a></li>
                                    <li><a href="#pricing" className="hover:text-blue-600 dark:hover:text-blue-400">Tarifs</a></li>
                                </ul>
                            </div>
                            
                            <div>
                                <h4 className="font-semibold text-gray-900 dark:text-white mb-4">Support</h4>
                                <ul className="space-y-2 text-gray-600 dark:text-gray-400">
                                    <li><a href="#" className="hover:text-blue-600 dark:hover:text-blue-400">Documentation</a></li>
                                    <li><a href="#" className="hover:text-blue-600 dark:hover:text-blue-400">API</a></li>
                                    <li><a href="#contact" className="hover:text-blue-600 dark:hover:text-blue-400">Contact</a></li>
                                </ul>
                            </div>
                            
                            <div>
                                <h4 className="font-semibold text-gray-900 dark:text-white mb-4">Légal</h4>
                                <ul className="space-y-2 text-gray-600 dark:text-gray-400">
                                    <li><a href="#" className="hover:text-blue-600 dark:hover:text-blue-400">Confidentialité</a></li>
                                    <li><a href="#" className="hover:text-blue-600 dark:hover:text-blue-400">Conditions</a></li>
                                    <li><a href="#" className="hover:text-blue-600 dark:hover:text-blue-400">RGPD</a></li>
                                </ul>
                            </div>
                        </div>
                        
                        <div className="mt-8 pt-8 border-t border-gray-200 dark:border-gray-700 text-center text-gray-600 dark:text-gray-400">
                            <p>&copy; 2026 ImmoPro. Tous droits réservés.</p>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}

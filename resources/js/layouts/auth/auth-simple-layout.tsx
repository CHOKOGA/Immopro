import { Link } from '@inertiajs/react';
import ImmoProLogo237Icon from '@/components/immo-pro-237-logo-icon';
import routes from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-gradient-to-br from-green-50 via-white to-emerald-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 p-6 md:p-10">
            {/* Background pattern */}
            <div className="absolute inset-0 bg-grid-black/[0.02] dark:bg-grid-white/[0.02]" />
            
            <div className="relative w-full max-w-md">
                <div className="flex flex-col gap-8">
                    {/* Header avec logo */}
                    <div className="flex flex-col items-center gap-6 text-center">
                        <Link
                            href={routes.dashboard}
                            className="group flex flex-col items-center gap-4 transition-all duration-300 hover:scale-105"
                        >
                            <div className="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-white shadow-lg shadow-green-500/25 ring-4 ring-white/50 dark:bg-gray-800 dark:shadow-green-400/20 dark:ring-gray-800/50">
                                <ImmoProLogo237Icon className="size-10" />
                                {/* Effet de brillance */}
                                <div className="absolute inset-0 rounded-2xl bg-gradient-to-tr from-transparent via-white/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300" />
                            </div>
                            <div className="sr-only">ImmoPro</div>
                        </Link>

                        <div className="space-y-3">
                            <h1 className="text-3xl font-bold bg-gradient-to-r from-green-600 to-emerald-600 bg-clip-text text-transparent">
                                {title}
                            </h1>
                            <p className="text-center text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                                {description}
                            </p>
                        </div>
                    </div>
                    
                    {/* Formulaire */}
                    <div className="relative">
                        <div className="absolute inset-0 bg-gradient-to-r from-green-600/20 to-emerald-600/20 rounded-2xl blur-xl" />
                        <div className="relative bg-white/80 backdrop-blur-sm dark:bg-gray-800/80 rounded-2xl shadow-2xl shadow-green-500/10 dark:shadow-black/20 border border-gray-200/50 dark:border-gray-700/50 p-8">
                            {children}
                        </div>
                    </div>
                    
                    {/* Footer */}
                    <div className="text-center">
                        <p className="text-xs text-gray-500 dark:text-gray-500">
                            © 2026 ImmoPro. Tous droits réservés.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    );
}

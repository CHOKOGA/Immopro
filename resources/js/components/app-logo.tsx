import ImmoProLogoIcon from '@/components/immo-pro-logo-icon';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-gradient-to-br from-green-600 to-emerald-600 text-white shadow-lg shadow-green-500/25">
                <ImmoProLogoIcon className="size-5" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold bg-gradient-to-r from-green-600 to-emerald-600 bg-clip-text text-transparent">
                    ImmoPro
                </span>
                <span className="truncate text-xs text-gray-500 dark:text-gray-400">
                    Votre partenaire immobilier
                </span>
            </div>
        </>
    );
}

import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import routes from '@/routes';
import { useState } from 'react';

type Props = {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
}: Props) {
    const [focusedField, setFocusedField] = useState<string | null>(null);

    return (
        <AuthLayout
            title="Bienvenue sur ImmoPro"
            description="Connectez-vous pour accéder à votre tableau de bord immobilier"
        >
            <Head title="Connexion - ImmoPro" />

            <Form
                action={routes.login}
                method="POST"
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        {/* Message de statut */}
                        {status && (
                            <div className="rounded-lg bg-green-50 dark:bg-green-900/20 p-4 text-sm text-green-700 dark:text-green-300 border border-green-200 dark:border-green-800">
                                {status}
                            </div>
                        )}

                        <div className="grid gap-6">
                            {/* Champ Email */}
                            <div className="grid gap-2">
                                <Label htmlFor="email" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Adresse email
                                </Label>
                                <div className="relative">
                                    <div className={`absolute inset-0 rounded-lg bg-gradient-to-r transition-all duration-300 ${
                                        focusedField === 'email' 
                                            ? 'from-green-500/20 to-emerald-500/20' 
                                            : 'from-transparent to-transparent'
                                    }`} />
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        tabIndex={1}
                                        autoComplete="email"
                                        placeholder="jean.dupont@email.com"
                                        className={`relative bg-white/50 dark:bg-gray-800/50 backdrop-blur-sm border-gray-300 dark:border-gray-600 focus:border-green-500 focus:ring-green-500/20 transition-all duration-300 ${
                                            focusedField === 'email' ? 'shadow-lg shadow-green-500/10' : ''
                                        }`}
                                        onFocus={() => setFocusedField('email')}
                                        onBlur={() => setFocusedField(null)}
                                    />
                                </div>
                                <InputError
                                    message={errors.email}
                                    className="mt-2 text-red-500 dark:text-red-400"
                                />
                            </div>

                            {/* Champ Mot de passe */}
                            <div className="grid gap-2">
                                <div className="flex items-center justify-between">
                                    <Label htmlFor="password" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Mot de passe
                                    </Label>
                                    {canResetPassword && (
                                        <TextLink 
                                            href={routes.forgotPassword} 
                                            tabIndex={4}
                                            className="text-sm text-green-600 hover:text-green-500 dark:text-green-400 dark:hover:text-green-300 transition-colors duration-200"
                                        >
                                            Mot de passe oublié ?
                                        </TextLink>
                                    )}
                                </div>
                                <div className="relative">
                                    <div className={`absolute inset-0 rounded-lg bg-gradient-to-r transition-all duration-300 ${
                                        focusedField === 'password' 
                                            ? 'from-green-500/20 to-emerald-500/20' 
                                            : 'from-transparent to-transparent'
                                    }`} />
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        tabIndex={2}
                                        autoComplete="current-password"
                                        placeholder="••••••••"
                                        className={`relative bg-white/50 dark:bg-gray-800/50 backdrop-blur-sm border-gray-300 dark:border-gray-600 focus:border-green-500 focus:ring-green-500/20 transition-all duration-300 ${
                                            focusedField === 'password' ? 'shadow-lg shadow-green-500/10' : ''
                                        }`}
                                        onFocus={() => setFocusedField('password')}
                                        onBlur={() => setFocusedField(null)}
                                    />
                                </div>
                                <InputError
                                    message={errors.password}
                                    className="mt-2 text-red-500 dark:text-red-400"
                                />
                            </div>

                            {/* Remember me */}
                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                    className="border-gray-300 dark:border-gray-600 text-green-600 focus:ring-green-500/20"
                                />
                                <Label 
                                    htmlFor="remember" 
                                    className="text-sm text-gray-600 dark:text-gray-400 cursor-pointer select-none"
                                >
                                    Se souvenir de moi
                                </Label>
                            </div>
                        </div>

                        {/* Bouton de connexion */}
                        <Button
                            type="submit"
                            tabIndex={5}
                            className="w-full relative overflow-hidden bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-medium py-3 px-4 rounded-lg transition-all duration-300 transform hover:scale-[1.02] active:scale-[0.98] shadow-lg shadow-green-500/25 hover:shadow-green-500/35"
                            disabled={processing}
                        >
                            {processing ? (
                                <div className="flex items-center gap-2">
                                    <Spinner className="size-4" />
                                    <span>Connexion en cours...</span>
                                </div>
                            ) : (
                                <span>Se connecter</span>
                            )}
                            {/* Effet de brillance */}
                            <div className="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full hover:translate-x-full transition-transform duration-700" />
                        </Button>

                        {/* Lien d'inscription */}
                        {canRegister && (
                            <div className="text-center">
                                <p className="text-sm text-gray-600 dark:text-gray-400">
                                    Pas encore de compte ?{' '}
                                    <TextLink 
                                        href={routes.register} 
                                        tabIndex={6}
                                        className="font-medium text-green-600 hover:text-green-500 dark:text-green-400 dark:hover:text-green-300 transition-colors duration-200"
                                    >
                                        Créer un compte
                                    </TextLink>
                                </p>
                            </div>
                        )}
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}

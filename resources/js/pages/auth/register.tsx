import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import routes from '@/routes';
import { useState } from 'react';

export default function Register() {
    const [focusedField, setFocusedField] = useState<string | null>(null);
    const [selectedRole, setSelectedRole] = useState<'client' | 'owner'>('client');

    return (
        <AuthLayout
            title="Rejoignez ImmoPro"
            description="Créez votre compte pour commencer votre aventure immobilière"
        >
            <Head title="Inscription - ImmoPro" />
            <Form
                action={routes.register}
                method="POST"
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        {/* Sélection du rôle */}
                        <div className="grid gap-2">
                            <Label className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Je suis un
                            </Label>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="relative">
                                    <input
                                        type="radio"
                                        id="role_client"
                                        name="role"
                                        value="client"
                                        checked={selectedRole === 'client'}
                                        onChange={() => setSelectedRole('client')}
                                        className="peer sr-only"
                                    />
                                    <label
                                        htmlFor="role_client"
                                        className={`relative flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 p-4 text-center transition-all duration-300 ${
                                            selectedRole === 'client'
                                                ? 'border-green-500 bg-green-50 dark:bg-green-900/20'
                                                : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800 hover:border-gray-400 dark:hover:border-gray-500'
                                        }`}
                                    >
                                        <div className="mb-2 text-2xl">🏠</div>
                                        <div className="text-sm font-medium">Client</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            Je cherche un bien
                                        </div>
                                    </label>
                                </div>
                                <div className="relative">
                                    <input
                                        type="radio"
                                        id="role_owner"
                                        name="role"
                                        value="owner"
                                        checked={selectedRole === 'owner'}
                                        onChange={() => setSelectedRole('owner')}
                                        className="peer sr-only"
                                    />
                                    <label
                                        htmlFor="role_owner"
                                        className={`relative flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 p-4 text-center transition-all duration-300 ${
                                            selectedRole === 'owner'
                                                ? 'border-green-500 bg-green-50 dark:bg-green-900/20'
                                                : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800 hover:border-gray-400 dark:hover:border-gray-500'
                                        }`}
                                    >
                                        <div className="mb-2 text-2xl">🔑</div>
                                        <div className="text-sm font-medium">Propriétaire</div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            Je mets un bien en location
                                        </div>
                                    </label>
                                </div>
                            </div>
                            <InputError
                                message={errors.role}
                                className="mt-2 text-red-500 dark:text-red-400"
                            />
                        </div>

                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="first_name" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Prénom
                                </Label>
                                <div className="relative">
                                    <div className={`absolute inset-0 rounded-lg bg-gradient-to-r transition-all duration-300 ${
                                        focusedField === 'first_name' 
                                            ? 'from-green-500/20 to-emerald-500/20' 
                                            : 'from-transparent to-transparent'
                                    }`} />
                                    <Input
                                        id="first_name"
                                        type="text"
                                        required
                                        autoFocus
                                        tabIndex={1}
                                        autoComplete="given-name"
                                        name="first_name"
                                        placeholder="Jean"
                                        className={`relative bg-white/50 dark:bg-gray-800/50 backdrop-blur-sm border-gray-300 dark:border-gray-600 focus:border-green-500 focus:ring-green-500/20 transition-all duration-300 ${
                                            focusedField === 'first_name' ? 'shadow-lg shadow-green-500/10' : ''
                                        }`}
                                        onFocus={() => setFocusedField('first_name')}
                                        onBlur={() => setFocusedField(null)}
                                    />
                                </div>
                                <InputError
                                    message={errors.first_name}
                                    className="mt-2 text-red-500 dark:text-red-400"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="last_name" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Nom
                                </Label>
                                <div className="relative">
                                    <div className={`absolute inset-0 rounded-lg bg-gradient-to-r transition-all duration-300 ${
                                        focusedField === 'last_name' 
                                            ? 'from-green-500/20 to-emerald-500/20' 
                                            : 'from-transparent to-transparent'
                                    }`} />
                                    <Input
                                        id="last_name"
                                        type="text"
                                        required
                                        tabIndex={2}
                                        autoComplete="family-name"
                                        name="last_name"
                                        placeholder="Dupont"
                                        className={`relative bg-white/50 dark:bg-gray-800/50 backdrop-blur-sm border-gray-300 dark:border-gray-600 focus:border-green-500 focus:ring-green-500/20 transition-all duration-300 ${
                                            focusedField === 'last_name' ? 'shadow-lg shadow-green-500/10' : ''
                                        }`}
                                        onFocus={() => setFocusedField('last_name')}
                                        onBlur={() => setFocusedField(null)}
                                    />
                                </div>
                                <InputError
                                    message={errors.last_name}
                                    className="mt-2 text-red-500 dark:text-red-400"
                                />
                            </div>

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
                                        required
                                        tabIndex={3}
                                        autoComplete="email"
                                        name="email"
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

                            <div className="grid gap-2">
                                <Label htmlFor="password" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Mot de passe
                                </Label>
                                <div className="relative">
                                    <div className={`absolute inset-0 rounded-lg bg-gradient-to-r transition-all duration-300 ${
                                        focusedField === 'password' 
                                            ? 'from-green-500/20 to-emerald-500/20' 
                                            : 'from-transparent to-transparent'
                                    }`} />
                                    <PasswordInput
                                        id="password"
                                        required
                                        tabIndex={4}
                                        autoComplete="new-password"
                                        name="password"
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

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Confirmer le mot de passe
                                </Label>
                                <div className="relative">
                                    <div className={`absolute inset-0 rounded-lg bg-gradient-to-r transition-all duration-300 ${
                                        focusedField === 'password_confirmation' 
                                            ? 'from-green-500/20 to-emerald-500/20' 
                                            : 'from-transparent to-transparent'
                                    }`} />
                                    <PasswordInput
                                        id="password_confirmation"
                                        required
                                        tabIndex={5}
                                        autoComplete="new-password"
                                        name="password_confirmation"
                                        placeholder="••••••••"
                                        className={`relative bg-white/50 dark:bg-gray-800/50 backdrop-blur-sm border-gray-300 dark:border-gray-600 focus:border-green-500 focus:ring-green-500/20 transition-all duration-300 ${
                                            focusedField === 'password_confirmation' ? 'shadow-lg shadow-green-500/10' : ''
                                        }`}
                                        onFocus={() => setFocusedField('password_confirmation')}
                                        onBlur={() => setFocusedField(null)}
                                    />
                                </div>
                                <InputError
                                    message={errors.password_confirmation}
                                    className="mt-2 text-red-500 dark:text-red-400"
                                />
                            </div>

                            <Button
                                type="submit"
                                className="w-full relative overflow-hidden bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-medium py-3 px-4 rounded-lg transition-all duration-300 transform hover:scale-[1.02] active:scale-[0.98] shadow-lg shadow-green-500/25 hover:shadow-green-500/35"
                                tabIndex={6}
                                disabled={processing}
                            >
                                {processing ? (
                                    <div className="flex items-center gap-2">
                                        <Spinner className="size-4" />
                                        <span>Inscription en cours...</span>
                                    </div>
                                ) : (
                                    <span>Créer mon compte</span>
                                )}
                                {/* Effet de brillance */}
                                <div className="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full hover:translate-x-full transition-transform duration-700" />
                            </Button>
                        </div>

                        <div className="text-center">
                            <p className="text-sm text-gray-600 dark:text-gray-400">
                                Déjà un compte ?{' '}
                                <TextLink
                                    href={routes.login}
                                    tabIndex={7}
                                    className="font-medium text-green-600 hover:text-green-500 dark:text-green-400 dark:hover:text-green-300 transition-colors duration-200"
                                >
                                    Se connecter
                                </TextLink>
                            </p>
                        </div>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}

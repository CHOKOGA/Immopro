// Components
import { Form, Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import routes from '@/routes';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <AuthLayout
            title="Vérifiez votre email"
            description="Veuillez vérifier votre adresse email en cliquant sur le lien que nous venons de vous envoyer."
        >
            <Head title="Vérification email - ImmoPro" />

            {status === 'verification-link-sent' && (
                <div className="mb-4 rounded-lg bg-green-50 dark:bg-green-900/20 p-4 text-center text-sm font-medium text-green-700 dark:text-green-300 border border-green-200 dark:border-green-800">
                    Un nouveau lien de vérification a été envoyé à votre adresse email
                </div>
            )}

            <div className="space-y-6">
                <div className="text-center">
                    <p className="text-gray-600 dark:text-gray-400">
                        Si vous n'avez pas reçu l'email, vérifiez votre dossier spam ou
                    </p>
                    <p className="text-gray-600 dark:text-gray-400">
                        demandez un nouveau lien de vérification.
                    </p>
                </div>

                <Form
                    method="POST"
                    action={routes.verificationNotification}
                    className="flex justify-center"
                >
                    <Button
                        type="submit"
                        className="relative overflow-hidden bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-medium py-3 px-6 rounded-lg transition-all duration-300 transform hover:scale-[1.02] active:scale-[0.98] shadow-lg shadow-green-500/25 hover:shadow-green-500/35"
                    >
                        Renvoyer l'email de vérification
                        {/* Effet de brillance */}
                        <div className="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full hover:translate-x-full transition-transform duration-700" />
                    </Button>
                </Form>

                <div className="text-center">
                    <TextLink 
                        href={routes.logout} 
                        method="post"
                        className="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 transition-colors duration-200"
                    >
                        Se déconnecter
                    </TextLink>
                </div>
            </div>
        </AuthLayout>
    );
}

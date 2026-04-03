// Routes definition for Wayfinder
export const routes = {
    login: '/login',
    register: '/register',
    dashboard: '/dashboard',
    profile: '/profile',
    profileEdit: '/profile/edit',
    settings: '/settings',
    logout: '/logout',
    properties: '/properties',
    documents: '/documents',
    legal: '/legal',
    reservations: '/reservations',
    payments: '/payments',
    clients: '/clients',
    users: '/users',
    analytics: '/analytics',
    forgotPassword: '/forgot-password',
    resetPassword: '/reset-password',
    verifyEmail: '/email/verify',
    verificationNotification: '/email/verification-notification',
    // Routes spécifiques par rôle
    client: {
        dashboard: '/client/dashboard',
    },
    owner: {
        dashboard: '/owner/dashboard',
    },
    admin: {
        dashboard: '/admin/dashboard',
    },
    legalAdvisor: {
        dashboard: '/legal/dashboard',
    },
};

export default routes;

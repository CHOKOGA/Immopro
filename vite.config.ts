import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.tsx',
            refresh: false, // Désactiver HMR pour éviter les erreurs CORS
        }),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
    ],
    esbuild: {
        jsx: 'automatic',
    },
    server: {
        host: '127.0.0.1', // Forcer IPv4 au lieu de [::1]
        port: 3001,
        fs: {
            allow: ['..'],
        },
        cors: true,
        strictPort: true,
        hmr: {
            port: 3001,
            clientPort: 3001,
        },
    },
});

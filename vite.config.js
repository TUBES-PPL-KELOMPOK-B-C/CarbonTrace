import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/beranda-022.css',
                'resources/js/beranda-022.js',
                'resources/css/autentikasi-111.css',
                'resources/js/autentikasi-111.js',
                'resources/css/kalkulator-111.css',
                'resources/js/kalkulator-111.js',
                'resources/css/komunitas-111.css',
                'resources/js/statistik-komunitas-111.js',
                'resources/css/aplikasi-111.css',
                'resources/js/aplikasi-111.js',
                'resources/css/tema-111.css',
                'resources/js/tema-111.js',
                'resources/css/dashboard-111.css',
                'resources/css/rekomendasi-aksi-365.css',
                'resources/js/rekomendasi-aksi-365.js',
                'resources/js/rekomendasi-admin-365.js',
                'resources/js/rekomendasi-preview-365.js',
                'resources/js/pengumuman-365.js',
                'resources/css/pengumuman-365.css',
                'resources/js/grafik-tren-111.js',
                'resources/js/grafik-donat-111.js',
                'resources/css/target-pengingat-022.css',
                'resources/js/target-pengingat-022.js',
                'resources/css/profil-314.css',
                'resources/css/gamifikasi-015.css',
                'resources/css/bingkai-avatar-015.css',
                'resources/css/rumah-tangga-314.css',
                'resources/css/papan-peringkat-314.css',
                'resources/css/manajemen-pengguna-314.css',
                'resources/css/demo-presentasi-022.css',
                'resources/js/demo-presentasi-022.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

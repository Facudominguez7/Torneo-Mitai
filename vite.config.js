import fs from "node:fs";
import { defineConfig, loadEnv } from "vite";
import laravel from "laravel-vite-plugin";

// Un tema por edición agrega su propia entrada CSS en resources/css/temas y,
// si lo necesita, su entrada JS en resources/js/temas. Se enumeran al vuelo
// para que sumar un tema nuevo no requiera tocar este archivo (ver
// config/temas.php y resources/views/head.blade.php).
const entradasDeCarpeta = (ruta, extension) =>
    fs.existsSync(ruta)
        ? fs
            .readdirSync(ruta)
            .filter((archivo) => archivo.endsWith(extension))
            .sort()
            .map((archivo) => `${ruta}/${archivo}`)
        : [];

const entradasTemas = entradasDeCarpeta("resources/css/temas", ".css");
const entradasTemasJs = entradasDeCarpeta("resources/js/temas", ".js");

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), "");

    return {
        build: {
            // Minificación con esbuild (incluido en Vite, más rápido que terser)
            minify: 'esbuild',
            // Code splitting para mejor caché
            rollupOptions: {
                output: {
                    manualChunks: {
                        vendor: ['alpinejs', 'axios'],
                    },
                },
            },
            // Advertir si chunks son muy grandes
            chunkSizeWarningLimit: 500,
        },
        plugins: [
            laravel({
                input: [
                    "resources/css/app.css",
                    ...entradasTemas,
                    "resources/js/app.js",
                    ...entradasTemasJs,
                    "resources/js/welcome.js",
                    "resources/js/admin/admin.js",
                ],
                refresh: true,
            }),
        ],
        server: {
            host: true, // escucha en 0.0.0.0
            port: 5173,
            strictPort: true,
            hmr: {
                // Si accedes desde otra PC, configurar VITE_HMR_HOST con la IP LAN del servidor
                host: env.VITE_HMR_HOST || "127.0.0.1",
                port: 5173,
                protocol: "ws",
            },
            watch: {
                usePolling: false,
                ignored: ['**/node_modules/**', '**/vendor/**', '**/storage/**'],
                awaitWriteFinish: {
                    stabilityThreshold: 100,
                    pollInterval: 50
                }
            },
        },
    };
});

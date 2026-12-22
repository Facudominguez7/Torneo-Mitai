/**
 * Service Worker para Torneo Mitai
 */

const CACHE_NAME = 'torneo-mitai-v2';
const MENU_CACHE = 'mitai-menu';
const MENU_VIGENCIA = 60 * 1000;
const MENU_RUTAS = ['/', '/fixture', '/tabla-de-posiciones', '/tabla-de-goleadores', '/instancias-finales'];
const STATIC_ASSETS = ['/fotos/Logo_Mitai_SinFondo.png', '/logo-mitai.webp', '/offline.html'];

// Instalación
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting())
            .catch(() => { })
    );
});

// Activación
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then(names => Promise.all(names.filter(n => n !== CACHE_NAME).map(n => caches.delete(n))))
            .then(() => self.clients.claim())
    );
});

// Los archivos de /build llevan un hash en el nombre: guardados, no hace falta ir a la red.
const desdeCache = async (request) => {
    const guardado = await caches.match(request);
    if (guardado) return guardado;

    const response = await fetch(request);
    if (response.ok) {
        const cache = await caches.open(CACHE_NAME);
        cache.put(request, response.clone());
    }
    return response;
};

/*
 * Secciones del menú adelantadas: la app instalada las pide en segundo plano
 * (resources/js/publico/menu.js) y al tocarlas se abren sin esperar la red.
 * Valen un minuto, para no mostrar resultados viejos, y se descartan al enviar
 * un formulario o salir del menú, porque pudo cambiar la sesión.
 */
let tandaMenu = 0;
let pausaMenu = 0;

// Guardar y descartar van de a uno: una página de la sesión anterior no puede escribirse después del descarte.
let colaMenu = Promise.resolve();
const enCola = (tarea) => (colaMenu = colaMenu.then(tarea, tarea));

const olvidarMenu = () => {
    tandaMenu++;
    return enCola(() => caches.delete(MENU_CACHE));
};

const menuVigente = async (url) => {
    await colaMenu.catch(() => { });
    const guardada = await caches.match(url, { cacheName: MENU_CACHE });
    const vigente = guardada && Date.now() - Number(guardada.headers.get('x-guardada')) < MENU_VIGENCIA;
    return vigente ? guardada : null;
};

const adelantarMenu = async (urls) => {
    if (Date.now() < pausaMenu) return;
    const tanda = tandaMenu;
    for (const url of urls) {
        const { origin, pathname } = new URL(url);
        if (origin !== self.location.origin || !MENU_RUTAS.includes(pathname) || await menuVigente(url)) continue;

        const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html', Purpose: 'prefetch' } });
        if (!response.ok || response.redirected) continue;
        const headers = new Headers(response.headers);
        headers.set('x-guardada', String(Date.now()));
        const pagina = new Response(await response.blob(), { headers });
        await enCola(async () => {
            if (tanda !== tandaMenu) return;
            const cache = await caches.open(MENU_CACHE);
            await cache.put(url, pagina);
        });
        if (tanda !== tandaMenu) return;
    }
};

self.addEventListener('message', (event) => {
    if (event.data?.tipo === 'adelantar-menu') {
        event.waitUntil(adelantarMenu(event.data.urls).catch(() => { }));
    }
});

// Fetch - Network First
self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) return;
    if (event.request.method !== 'GET') {
        // Mientras el envío está en curso la sesión todavía puede ser la anterior.
        pausaMenu = Date.now() + 5000;
        event.waitUntil(olvidarMenu());
        return;
    }

    const navega = event.request.mode === 'navigate';
    const esMenu = MENU_RUTAS.includes(url.pathname);
    if (navega && !esMenu) event.waitUntil(olvidarMenu());
    if (url.pathname.startsWith('/Panel') || url.pathname.startsWith('/api')) return;

    if (url.pathname.startsWith('/build/')) {
        event.respondWith(desdeCache(event.request));
        return;
    }

    const deRed = () =>
        fetch(event.request)
            .then(response => {
                if (response.ok && /\.(png|jpg|jpeg|gif|svg|ico|css|js|woff2?)$/.test(url.pathname)) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                }
                return response;
            })
            .catch(() => caches.match(event.request).then(r => r || (event.request.mode === 'navigate' ? caches.match('/offline.html') : new Response('Offline', { status: 503 }))));

    event.respondWith(navega && esMenu && !['reload', 'no-cache'].includes(event.request.cache)
        ? menuVigente(event.request.url).then(guardada => guardada || deRed())
        : deRed());
});

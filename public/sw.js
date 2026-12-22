/**
 * Service Worker para Torneo Mitai
 */

const CACHE_NAME = 'torneo-mitai-v3';
const MENU_CACHE = 'mitai-menu';
const MENU_VIGENCIA = 60 * 1000;
const MENU_RESPALDO = 24 * 60 * 60 * 1000;
const MENU_MAXIMO = 30;
const RED_TRABADA = 2000;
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

// Los archivos de /build y los escudos cambian de nombre si cambia su contenido: guardados, no hace falta ir a la red.
const desdeCache = async (request) => {
    const guardado = await caches.match(request);
    if (guardado) return guardado;

    const response = await fetch(request);
    if (response.ok) {
        const copia = response.clone();
        // Sin lugar en el teléfono no se guarda, pero el archivo descargado sirve igual.
        await caches.open(CACHE_NAME).then((cache) => cache.put(request, copia)).catch(() => { });
    }
    return response;
};

/*
 * Secciones del menú adelantadas: la app instalada las pide en segundo plano
 * (resources/js/publico/menu.js) y al tocarlas se abren sin esperar la red.
 * Valen un minuto, para no mostrar resultados viejos. Después quedan como
 * respaldo: si la red se traba o falla, se muestra la última versión vista.
 * Se descartan al enviar un formulario o salir del menú, porque pudo cambiar la sesión.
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

const menuGuardado = async (url, edadMaxima) => {
    await colaMenu.catch(() => { });
    const guardada = await caches.match(url, { cacheName: MENU_CACHE });
    const vigente = guardada && Date.now() - Number(guardada.headers.get('x-guardada')) < edadMaxima;
    return vigente ? guardada : null;
};

const guardarMenu = async (url, response, tanda) => {
    if (!response.ok || response.redirected || Date.now() < pausaMenu) return;
    const headers = new Headers(response.headers);
    headers.set('x-guardada', String(Date.now()));
    const pagina = new Response(await response.blob(), { headers });
    await enCola(async () => {
        if (tanda !== tandaMenu) return;
        const cache = await caches.open(MENU_CACHE);
        await cache.put(url, pagina);
        const guardadas = await cache.keys();
        await Promise.all(guardadas.slice(0, -MENU_MAXIMO).map((vieja) => cache.delete(vieja)));
    });
};

const abrirMenu = async (event) => {
    const { request } = event;
    const recargar = ['reload', 'no-cache'].includes(request.cache);
    const vigente = recargar ? null : await menuGuardado(request.url, MENU_VIGENCIA);
    if (vigente) return vigente;

    const tanda = tandaMenu;
    let copia;
    const red = fetch(request).then((response) => {
        copia = response.clone();
        return response;
    });
    // Aunque ya se haya mostrado el respaldo, la página nueva queda guardada para la próxima.
    event.waitUntil(red.then(() => guardarMenu(request.url, copia, tanda)).catch(() => { }));
    const aTiempo = await Promise.race([
        red.catch(() => null),
        new Promise((listo) => setTimeout(listo, RED_TRABADA, null)),
    ]);
    if (aTiempo && aTiempo.status < 500) return aTiempo;

    const respaldo = await menuGuardado(request.url, MENU_RESPALDO);
    return respaldo || red.catch(() => caches.match('/offline.html'));
};

const adelantarMenu = async (urls) => {
    if (Date.now() < pausaMenu) return;
    const tanda = tandaMenu;
    for (const url of urls) {
        const { origin, pathname } = new URL(url);
        if (origin !== self.location.origin || !MENU_RUTAS.includes(pathname) || await menuGuardado(url, MENU_VIGENCIA)) continue;

        const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html', Purpose: 'prefetch' } });
        await guardarMenu(url, response, tanda);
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

    if (navega && esMenu) {
        event.respondWith(abrirMenu(event));
        return;
    }

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/fotos/equipos/chicos/')) {
        event.respondWith(desdeCache(event.request));
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then(response => {
                if (response.ok && /\.(png|jpg|jpeg|gif|svg|ico|css|js|woff2?)$/.test(url.pathname)) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                }
                return response;
            })
            .catch(() => caches.match(event.request).then(r => r || (event.request.mode === 'navigate' ? caches.match('/offline.html') : new Response('Offline', { status: 503 }))))
    );
});

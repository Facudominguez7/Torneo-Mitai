// App instalada: pide por adelantado las demás secciones del menú para abrirlas al
// instante. Las guarda el service worker (public/sw.js) durante un minuto.
const instalada = () => navigator.standalone === true || matchMedia('(display-mode: standalone)').matches

export function iniciarMenu() {
    const servicio = navigator.serviceWorker?.controller
    if (!servicio || !instalada() || navigator.connection?.saveData) return

    const adelantar = () => {
        const urls = [...document.querySelectorAll('.ce-pestanas > a:not([aria-current])')].map((enlace) => enlace.href)
        servicio.postMessage({ tipo: 'adelantar-menu', urls })
    }
    // Después de cargar, para no competir con la página que se está mirando.
    const cuandoTermine = () => setTimeout(adelantar, 600)
    if (document.readyState === 'complete') cuandoTermine()
    else addEventListener('load', cuandoTermine, { once: true })
}

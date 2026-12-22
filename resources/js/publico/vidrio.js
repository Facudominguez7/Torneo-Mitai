// Controles de vidrio: pestaña activa, encogido al bajar, menús, brillo y refracción.
const raiz = document.documentElement
const conMouse = matchMedia('(hover: hover) and (pointer: fine)')
const sinMovimiento = matchMedia('(prefers-reduced-motion: reduce)')

function iniciarPestanas() {
    const barra = document.querySelector('.ce-pestanas')
    const gota = barra?.querySelector('.ce-gota')
    const activa = barra?.querySelector(':scope > a[aria-current]')
    if (!activa) return

    const ubicar = (enlace) => {
        const lateral = getComputedStyle(barra).flexDirection === 'column'
        return {
            transform: `translate(${enlace.offsetLeft}px, ${lateral ? enlace.offsetTop : 0}px)`,
            width: `${enlace.offsetWidth}px`,
            height: lateral ? `${enlace.offsetHeight}px` : 'auto',
        }
    }
    const asentar = () => Object.assign(gota.style, ubicar(activa))
    asentar()
    new ResizeObserver(asentar).observe(barra)

    // Al tocar otra pestaña la gota se adelanta mientras carga la página.
    barra.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('.ce-pestanas > a')
        if (!enlace || enlace === activa || evento.metaKey || evento.ctrlKey || sinMovimiento.matches) return
        gota.animate([ubicar(activa), ubicar(enlace)], { duration: 320, easing: 'cubic-bezier(.2, .8, .3, 1.2)', fill: 'forwards' })
    })
    addEventListener('pageshow', (evento) => {
        if (evento.persisted) gota.getAnimations().forEach((animacion) => animacion.cancel())
    })
}

function iniciarDesplazamiento() {
    const titulo = document.querySelector('.ce-barra-titulo')
    let anterior = 0
    const actualizar = () => {
        const actual = Math.max(0, scrollY)
        const encabezado = document.querySelector('h1')
        if (titulo && encabezado && titulo.textContent !== encabezado.textContent) titulo.textContent = encabezado.textContent
        raiz.classList.toggle('ce-bajo', actual > 36)
        if (Math.abs(actual - anterior) > 6) {
            raiz.classList.toggle('ce-encoge', actual > anterior && actual > 120)
            anterior = actual
        }
    }
    addEventListener('scroll', actualizar, { passive: true })
    actualizar()
}

function iniciarMenus() {
    const menus = [...document.querySelectorAll('[data-ce-menu]')]
    document.addEventListener('click', (evento) => {
        const actual = evento.target.closest('[data-ce-menu]')
        menus.forEach((menu) => { if (menu !== actual) menu.open = false })
    })
    document.addEventListener('keydown', ({ key: tecla }) => {
        const abierto = menus.find((menu) => menu.open)
        if (tecla !== 'Escape' || !abierto) return
        abierto.open = false
        abierto.querySelector('summary').focus()
    })
    menus.forEach((menu) => menu.addEventListener('focusout', (evento) => {
        if (evento.relatedTarget && !menu.contains(evento.relatedTarget)) menu.open = false
    }))

    const opaco = document.getElementById('ce-opaco')
    const reflejar = () => opaco?.setAttribute('aria-checked', String(raiz.dataset.vidrio === 'opaco'))
    opaco?.addEventListener('click', () => {
        const activar = raiz.dataset.vidrio !== 'opaco'
        if (activar) raiz.dataset.vidrio = 'opaco'
        else delete raiz.dataset.vidrio
        try {
            localStorage.setItem('mitai_vidrio', activar ? 'opaco' : 'transparente')
        } catch {
            // Sin almacenamiento vale hasta recargar.
        }
        reflejar()
    })
    reflejar()
}

/** Mapa de desplazamiento con la curva del bisel de un vidrio redondeado. */
function mapaDeBisel(ancho, alto) {
    const lienzo = document.createElement('canvas')
    lienzo.width = ancho
    lienzo.height = alto
    const contexto = lienzo.getContext('2d')
    const imagen = contexto.createImageData(ancho, alto)
    const radio = Math.min(ancho, alto, 64) / 2
    const bisel = Math.min(radio * .72, 20)

    for (let fila = 0; fila < alto; fila++) {
        for (let columna = 0; columna < ancho; columna++) {
            const x = columna + .5 - ancho / 2
            const y = fila + .5 - alto / 2
            const dx = Math.abs(x) - (ancho / 2 - radio)
            const dy = Math.abs(y) - (alto / 2 - radio)
            const largo = Math.hypot(Math.max(dx, 0), Math.max(dy, 0))
            const alBorde = radio - (largo + Math.min(Math.max(dx, dy), 0))
            let normal = dx > dy ? [Math.sign(x), 0] : [0, Math.sign(y)]
            if (largo > .01) normal = [Math.max(dx, 0) / largo * Math.sign(x), Math.max(dy, 0) / largo * Math.sign(y)]
            const fuerza = Math.max(0, 1 - alBorde / bisel) ** 3 * 127
            imagen.data.set([128 - normal[0] * fuerza, 128 - normal[1] * fuerza, 128, 255], (fila * ancho + columna) * 4)
        }
    }
    contexto.putImageData(imagen, 0, 0)
    return lienzo.toDataURL()
}

/**
 * Refracción del borde. Solo Chromium admite filtros SVG en backdrop-filter;
 * en Safari y Firefox quedan el desenfoque y el filo de luz del CSS. En el
 * teléfono no se usa: recalcularlo al desplazarse frena la página.
 */
function iniciarLentes() {
    const filtros = document.getElementById('ce-lentes')
    if (!filtros || !conMouse.matches || !/Chrom(e|ium)\//.test(navigator.userAgent) || matchMedia('(prefers-reduced-transparency: reduce)').matches) return

    const creados = new Set()
    const aplicar = (elemento) => {
        const ancho = Math.round(elemento.offsetWidth)
        const alto = Math.round(elemento.offsetHeight)
        if (!ancho || !alto || ancho > 700 || alto > 200) {
            elemento.style.removeProperty('--lente')
            return
        }
        const id = `ce-lente-${ancho}x${alto}`
        if (!creados.has(id)) {
            creados.add(id)
            filtros.insertAdjacentHTML('beforeend', `<filter id="${id}" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB"><feImage href="${mapaDeBisel(ancho, alto)}" x="0" y="0" width="${ancho}" height="${alto}" result="mapa" preserveAspectRatio="none"/><feDisplacementMap in="SourceGraphic" in2="mapa" scale="46" xChannelSelector="R" yChannelSelector="G"/></filter>`)
        }
        elemento.style.setProperty('--lente', `url(#${id})`)
    }

    // Espera a que termine el cambio de tamaño para no generar un mapa por cuadro.
    let espera
    const pendientes = new Set()
    const observador = new ResizeObserver((entradas) => {
        entradas.forEach(({ target }) => pendientes.add(target))
        clearTimeout(espera)
        espera = setTimeout(() => {
            pendientes.forEach(aplicar)
            pendientes.clear()
        }, 120)
    })
    document.querySelectorAll('.ce-barra .ce-redondo, .ce-barra .ce-pildora, .ce-pestanas, .ce-buscar').forEach((elemento) => observador.observe(elemento))
}

export function iniciarVidrio() {
    iniciarPestanas()
    iniciarDesplazamiento()
    iniciarMenus()
    iniciarLentes()
    if (!conMouse.matches) return
    document.addEventListener('pointermove', (evento) => {
        const vidrio = evento.target.closest?.('.ce-vidrio')
        if (!vidrio) return
        const caja = vidrio.getBoundingClientRect()
        vidrio.style.setProperty('--x', `${evento.clientX - caja.left}px`)
        vidrio.style.setProperty('--y', `${evento.clientY - caja.top}px`)
    }, { passive: true })
}

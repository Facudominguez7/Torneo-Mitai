// vidrio-liquido — montaje vanilla de Liquid Glass sobre elementos del DOM.
//
// Port reducido y sin React de `glass-layer.tsx` de Liquid Glass UI: cada elemento
// marcado con `data-vidrio="<variante>"` recibe un <canvas> detrás de su contenido
// que dibuja el vidrio con el motor compartido de `engine.ts` (copiado verbatim).
// Los valores de cada variante (tinte, blur, ópticas) son los de los componentes
// de origen (GlassCard, GlassDialog, GlassInput/GlassSearch, GlassButton).
//
// El canvas sobresale del host a propósito (el sangrado que necesita la lente), pero vive
// dentro de una capa absoluta con overflow oculto y el radio del host: así el vidrio nunca
// agranda el documento ni los contenedores con scroll. Un host puede pedir que el vidrio
// exista solo en cierto estado con `data-vidrio-cuando="<selector CSS>"` (el host o un
// ancestro deben coincidir); la barra pública lo usa por defecto para mostrarse solo con la
// cápsula condensada.
//
// Sin WebGL2, con el contexto perdido o si el montaje falla no se toca el DOM:
// queda el aspecto CSS que ya trae el tema. Con prefers-reduced-motion el motor
// congela los resortes (render estático, sin animación).
//
// Origen: https://github.com/bilalgursen/liquid-glass
// Copyright (c) 2026 Bilal Abdullah Gürşen — licencia MIT (ver LICENSE).

import { drawDom } from './dom-snapshot'
import {
    DESIGN_HEIGHT,
    SPRINGS,
    clamp,
    cohesionSoftness,
    getGlassEngine,
    lerp,
    mixRgb,
    rgbCss,
    stepSpring,
    surfaceColorOf,
} from './engine'

/** Tamaño de la respuesta de hover/press (verbatim de glass-layer.tsx). */
const PRESS_SCALE = 1.08
const HOVER_SCALE = 1.04
const HOVER_GROW = 0.08
const MAX_GROW_PX = 6

/** GlassCard (verbatim de glass-card.tsx). */
const CARD_OPTICS = {
    bendMode: 'radial',
    borderColor: '#000000',
    borderAlpha: 0,
    borderWidth: 0.95,
    outlineColor: '#000000',
    outlineAlpha: 0,
    outlineWidth: 0.1,
    frostMix: 1,
    frostEdge: 1,
    saturation: 1.5,
    refraction: 1,
    bendDepth: 0.7,
    bendCurve: 12,
    dispersion: 0,
    magnify: 0,
    light: 0,
    cursorLight: false,
    shadow: 0,
}
const CARD_TINT = 0.85
const CARD_BLUR = 3
const CARD_DARK = {
    tintColor: '#282828',
    tint: 0.62,
    borderColor: '#ffffff',
    borderAlpha: 0.45,
    outlineColor: '#000000',
    outlineAlpha: 0.17,
}

/** GlassDialog (verbatim de glass-dialog.tsx). */
const PANE_OPTICS = {
    borderColor: '#000000',
    borderAlpha: 0.08,
    borderWidth: 0.3,
    frostMix: 0.89,
    frostEdge: 1.15,
    bendDepth: 0.7,
    bendCurve: 12,
}
const PANE_TINT = 0.6
const PANE_BLUR = 10.25
const PANE_DARK = { tintColor: '#000000', borderColor: '#ffffff', borderAlpha: 0.79 }

/** GlassInput / GlassSearch (verbatim de glass-input.tsx y glass-search.tsx). */
const FIELD_OPTICS = {
    outlineColor: '#000000',
    outlineAlpha: 0.13,
    outlineWidth: 0.85,
    inner: 0.25,
    reflection: 0.25,
    caustic: 0.25,
    rim: 0.75,
    mirror: 0.25,
    saturation: 2,
    shadow: 1.74,
    shadowSoftness: 4.17,
    shadowOffset: 1.82,
    shadowFlush: true,
}
const FIELD_TINT = 0.74
const FIELD_BLUR = 3.5

/**
 * Variantes que entiende `data-vidrio`. Cada una fija los valores que los
 * componentes de origen le pasan a GlassLayer; `swell` solo en los botones.
 */
const VARIANTES = {
    capsula: { tint: 0.6, blur: 0, swell: false, optics: {} },
    boton: { tint: 0.6, blur: 0, swell: true, optics: {} },
    selector: { tint: 0.6, blur: 0, swell: false, optics: { refraction: 0.6 } },
    barra: {
        tint: CARD_TINT,
        blur: CARD_BLUR,
        swell: false,
        optics: { ...CARD_OPTICS, dark: CARD_DARK },
    },
    panel: {
        tint: PANE_TINT,
        blur: PANE_BLUR,
        swell: false,
        optics: { ...PANE_OPTICS, dark: PANE_DARK },
    },
    buscador: {
        tint: FIELD_TINT,
        blur: FIELD_BLUR,
        swell: false,
        restHeight: 48,
        optics: FIELD_OPTICS,
    },
}

/** Alias de nombres que usan las vistas del tema. */
const ALIAS = {
    dialogo: 'panel',
    toast: 'panel',
    aviso: 'panel',
    menu: 'panel',
    tabbar: 'barra',
    pill: 'selector',
    pildora: 'capsula',
}

const VARIANTE_POR_DEFECTO = 'capsula'

/**
 * Condición de visibilidad por defecto de cada variante (ver `data-vidrio-cuando`). La barra
 * pública solo lleva vidrio cuando la navegación la condensa en cápsula flotante: el JS de la
 * navegación pone `.nav-condensada` en `#nav-principal` al pasar los 40px de scroll.
 *
 * @type {Record<string, string>}
 */
const CUANDO_POR_DEFECTO = {
    barra: '.nav-condensada .nav-capsula',
}

/** @type {WeakMap<Element, { desmontar: () => void, despertar: () => void }>} */
const montados = new WeakMap()

/** Elementos que no pintan hijos: el canvas no se vería (el buscador se marca en su envoltura). */
const NO_ALOJA_HIJOS = new Set(['INPUT', 'TEXTAREA', 'SELECT', 'IMG', 'VIDEO', 'AUDIO', 'SVG', 'IFRAME', 'BR', 'HR', 'CANVAS'])

function varianteDe(nombre) {
    const clave = String(nombre ?? '').trim()
    const resuelta = ALIAS[clave] ?? clave
    return Object.prototype.hasOwnProperty.call(VARIANTES, resuelta) ? resuelta : VARIANTE_POR_DEFECTO
}

/**
 * Monta el vidrio líquido sobre un elemento. Devuelve el control para desmontarlo o
 * null cuando no hay WebGL2 (en ese caso el DOM queda intacto y sigue el CSS del tema).
 *
 * @param {HTMLElement} host
 * @param {{ variante?: string }} [opciones]
 */
export function montarVidrio(host, opciones = {}) {
    if (!(host instanceof HTMLElement) || !host.isConnected || NO_ALOJA_HIJOS.has(host.tagName)) {
        return null
    }

    if (montados.has(host)) {
        return montados.get(host)
    }

    const motor = getGlassEngine()

    if (!motor) {
        return null
    }

    const variante = varianteDe(opciones.variante ?? host.dataset.vidrio)
    const cuando = (host.dataset.vidrioCuando ?? '').trim() || CUANDO_POR_DEFECTO[variante] || ''
    let selectorCuando = null

    if (cuando) {
        try {
            host.closest(cuando)
            selectorCuando = cuando
        } catch {
            selectorCuando = null
        }
    }

    const permitido = () => selectorCuando === null || host.closest(selectorCuando) !== null

    let permitidoAhora = permitido()
    let enPantalla = false

    const cfg = VARIANTES[variante]
    const swell = cfg.swell === true
    const optics = cfg.optics
    const tint = cfg.tint
    const blur = cfg.blur
    const restHeight = cfg.restHeight ?? null

    const capa = document.createElement('div')
    capa.setAttribute('aria-hidden', 'true')
    capa.style.position = 'absolute'
    capa.style.inset = '0'
    capa.style.zIndex = '-1'
    capa.style.overflow = 'hidden'
    capa.style.borderRadius = 'inherit'
    capa.style.pointerEvents = 'none'

    const canvas = document.createElement('canvas')
    const ctx = canvas.getContext('2d')

    if (!ctx) {
        return null
    }

    canvas.setAttribute('aria-hidden', 'true')
    canvas.style.position = 'absolute'
    canvas.style.zIndex = '0'
    canvas.style.maxWidth = 'none'
    canvas.style.pointerEvents = 'none'
    canvas.style.width = '0px'
    canvas.style.height = '0px'

    // El canvas absoluto se mide contra el padding box del host: necesita estar posicionado y
    // aislar su contexto de apilamiento para que su z-index -1 quede sobre el fondo del host y
    // debajo de su contenido (igual que el CSS de origen de la librería).
    if (getComputedStyle(host).position === 'static') {
        host.style.position = 'relative'
    }

    const aisloAqui = host.style.isolation !== 'isolate'

    if (aisloAqui) {
        host.style.isolation = 'isolate'
    }

    // La capa recorta el sangrado del canvas al radio del host (el canvas se posiciona contra la
    // capa, que ocupa su padding box: las mismas coordenadas que tenía contra el host).
    capa.appendChild(canvas)

    if (!permitidoAhora) {
        capa.style.display = 'none'
    }

    host.insertBefore(capa, host.firstChild)
    host.dataset.vidrioVariante = variante

    // engine.ts (verbatim) resuelve el host como `canvas.parentElement`; le devolvemos el host
    // real para que siga conteniendo, midiendo y escalando el elemento y no la capa que recorta.
    Object.defineProperty(canvas, 'parentElement', { configurable: true, get: () => host })

    let w = 0
    let h = 0
    /** Radio propio del host en px; null = píldora. */
    let corner = null
    let corners = null
    let surface = [1, 1, 1]
    let color = [
        [1, 1, 1],
        [1, 1, 1],
    ]
    let border = null
    let borderAlpha = 1
    let outline = null
    let darkGlass = false
    let colorT = 1
    let hovered = false
    let pressed = false
    let ready = false

    const page = {
        canvas: document.createElement('canvas'),
        ctx: null,
        key: '',
        at: 0,
        stale: true,
        size: '',
        lx: 0,
        ly: 0,
        sx: 0,
        sy: 0,
        read: '',
        a: 1,
        d: 1,
        scrolled: false,
        timer: 0,
    }

    const press = { x: 0, v: 0 }
    const growX = { x: 0, v: 0 }
    const growY = { x: 0, v: 0 }
    const scaleS = { x: 1, v: 0 }

    const maxScale = () => 1 + (2 * MAX_GROW_PX) / Math.max(w, 1)

    /**
     * Pinta en el lienzo del motor lo que hay detrás del vidrio (foto del DOM con
     * drawDom), reutilizando la última foto mientras el vidrio siga encima de ella.
     */
    const pintarFondo = (back, padX, padTop, padBottom) => {
        back.translate(padX, padTop)
        back.fillStyle = rgbCss(surface)
        back.fillRect(-padX, -padTop, w + 2 * padX, h + padTop + padBottom)

        const root = document.body
        const r = host.getBoundingClientRect()
        const lx = r.left + (r.width - w) / 2
        const ly = r.top + (r.height - h) / 2
        const target = back.canvas
        const key = `${target.width}:${target.height}:${Math.round(lx * 2)}:${Math.round(ly * 2)}:${Math.round(scrollX)}:${Math.round(scrollY)}`
        const now = performance.now()

        if (!page.ctx) {
            page.ctx = page.canvas.getContext('2d')
        }

        const region = { left: lx - padX, top: ly - padTop, right: lx + w + padX, bottom: ly + h + padBottom }
        const dx = lx - page.lx + scrollX - page.sx
        const dy = ly - page.ly + scrollY - page.sy
        const rides = page.size === `${target.width}:${target.height}` && Math.abs(dx) < 0.05 && Math.abs(dy) < 0.05
        const at = back.getTransform()
        const moved = key !== page.key
        const byScroll = page.scrolled
        page.scrolled = false
        const aged = now - page.at > 120
        const carried = rides && byScroll
        const again = !!page.ctx && (page.stale || (moved && !rides) || (aged && !carried))

        clearTimeout(page.timer)
        page.timer = 0

        if (page.ctx && again) {
            page.stale = false
            page.key = key
            page.at = now
            page.size = `${target.width}:${target.height}`
            page.lx = lx
            page.ly = ly
            page.sx = scrollX
            page.sy = scrollY
            page.a = at.a
            page.d = at.d

            if (page.canvas.width !== target.width || page.canvas.height !== target.height) {
                page.canvas.width = target.width
                page.canvas.height = target.height
            }

            const pc2 = page.ctx
            pc2.setTransform(1, 0, 0, 1, 0, 0)
            pc2.clearRect(0, 0, page.canvas.width, page.canvas.height)
            pc2.setTransform(at.a, at.b, at.c, at.d, at.e, at.f)
            drawDom(pc2, root, {
                origin: { left: lx, top: ly },
                region,
                pinnedIn: region,
                skip: (el) =>
                    el === host || el.hasAttribute('data-vidrio-omito') || el.hasAttribute('data-glass-skip'),
                onStale: () => {
                    page.stale = true
                    view.dirty = true
                    motor.wake()
                },
            })
        }

        const kept = rides && !again
        const ox = kept ? -Math.round(page.a * dx) : 0
        const oy = kept ? -Math.round(page.d * dy) : 0

        back.save()
        back.setTransform(1, 0, 0, 1, 0, 0)
        back.drawImage(page.canvas, ox, oy)
        back.restore()

        if (!kept) {
            // Cuando el vidrio se aquieta, toma una foto propia desde donde quedó.
            page.timer = window.setTimeout(() => {
                page.stale = true
                view.repaint = true
                motor.wake()
            }, 120)
        }

        const read = `${target.width}:${target.height}:${ox}:${oy}`
        const shifted = read !== page.read
        page.read = read

        return again || shifted
    }

    /** @type {import('./engine').GlassView} */
    const view = {
        canvas,
        ctx,
        dirty: true,
        visible: false,
        // Sin el destello de "botón" del motor: así los botones no se funden entre sí (COHESION).
        button: false,
        pull: false,
        grow: 1,
        step: (dt, still) => {
            if (still || document.hidden) {
                press.x = growX.x = growY.x = press.v = growX.v = growY.v = 0
                scaleS.x = 1
                scaleS.v = 0
                view.grow = 1
                if (colorT !== 1) {
                    view.dirty = true
                }
                colorT = 1
                return false
            }

            const hov = hovered ? 1 : 0
            const down = pressed || (swell && view.held === true)
            const target = down ? Math.min(PRESS_SCALE, maxScale()) : hov ? Math.min(HOVER_SCALE, maxScale()) : 1
            const a = stepSpring(press, down ? 1 : 0, SPRINGS.press, dt)
            const b = stepSpring(growX, hov, SPRINGS.hoverX, dt)
            const c = stepSpring(growY, hov, SPRINGS.hoverY, dt)
            const d = stepSpring(scaleS, target, SPRINGS.press, dt)
            view.grow = scaleS.x
            const fading = 1 - colorT > 0.004
            colorT = fading ? colorT + (1 - colorT) * Math.min(1, dt * 14) : 1

            return a || b || c || d || fading
        },
        lens: (refresh) => {
            if (refresh) {
                w = host.offsetWidth
                h = host.offsetHeight
                const estilo = getComputedStyle(host)
                const pxOf = (radio) =>
                    radio.endsWith('%') ? (Math.min(w, h) * parseFloat(radio)) / 100 : parseFloat(radio) || 0
                const px = pxOf(estilo.borderTopLeftRadius)
                corner = px >= Math.min(w, h) / 2 - 0.5 ? null : px
                const cuatro = [
                    px,
                    pxOf(estilo.borderTopRightRadius),
                    pxOf(estilo.borderBottomRightRadius),
                    pxOf(estilo.borderBottomLeftRadius),
                ]
                corners = corner !== null && cuatro.some((r) => Math.abs(r - px) > 0.01) ? cuatro : null

                const s = motor.resolveColor(surfaceColorOf(host.parentElement))
                surface = [s[0], s[1], s[2]]

                const o = optics
                const lum = 0.2126 * surface[0] + 0.7152 * surface[1] + 0.0722 * surface[2]
                const propio =
                    o.tintColor ||
                    estilo.getPropertyValue('--vidrio-tinta').trim() ||
                    estilo.getPropertyValue('--glass-tint').trim() ||
                    (lum > 0.5 ? '' : (o.dark?.tintColor ?? ''))
                const t = propio ? motor.resolveColor(propio) : null
                const tc = t ? [t[0], t[1], t[2]] : lum > 0.5 ? [1, 1, 1] : [0, 0, 0]
                const tono = 0.2126 * tc[0] + 0.7152 * tc[1] + 0.0722 * tc[2] > 0.5 ? 'light' : 'dark'

                if (host.dataset.vidrioTono !== tono) {
                    host.dataset.vidrioTono = tono
                }

                darkGlass = tono === 'dark'
                color = [tc, tc]

                const line = darkGlass ? { ...o, ...o.dark } : o
                const bc = line?.borderColor && (line.borderAlpha ?? 0) > 0 ? motor.resolveColor(line.borderColor) : null
                border = bc ? [[bc[0], bc[1], bc[2]], [bc[0], bc[1], bc[2]]] : null
                borderAlpha = bc ? clamp((line?.borderAlpha ?? 0) * bc[3]) : 1
                const oc =
                    (line?.outlineAlpha ?? 0) > 0 ? motor.resolveColor(line?.outlineColor || '#000000') : null
                outline = oc ? { color: [oc[0], oc[1], oc[2]], alpha: clamp((line?.outlineAlpha ?? 0) * oc[3]) } : null
                colorT = 1
            }

            if (w < 2 || h < 2) {
                return null
            }

            const p = clamp(press.x, -0.12, 1.15)
            const s = Math.max(0.5, scaleS.x)
            const k = lerp(1, Math.min(PRESS_SCALE, maxScale()), p) / s
            const grow = (h * HOVER_GROW) / s
            const sh = Math.max(1, restHeight ?? h)
            const hy = (h / 2) * k + grow * growY.x
            const reach = (w / 2) * k + grow * growX.x
            const melt = swell ? Math.ceil(cohesionSoftness(h) / 4) + 3 : 0
            const cast = (optics.shadow ?? 1) > 0
            const softly = (swell ? 34 : 34 * 0.6) * Math.max(0.05, optics.shadowSoftness ?? 1) * 1.5
            const below =
                ((swell ? 22 : 22 * 0.5) * Math.max(0, optics.shadowOffset ?? 1) * 1.6 + softly) / DESIGN_HEIGHT
            const beside =
                cast && (optics.shadowSoftness ?? 1) > 1 ? Math.ceil((sh * softly) / DESIGN_HEIGHT) + 8 : 0

            const bevelWidth =
                optics.bendMode !== 'bezel'
                    ? 0
                    : optics.bendDepth === undefined
                      ? Math.min(0.3 * Math.min(w, h), 36)
                      : (clamp(optics.bendDepth) * Math.min(w, h)) / 2
            const bezel =
                bevelWidth > 0
                    ? {
                          depth: bevelWidth,
                          bend: (optics.refraction ?? 2) * 0.5 * bevelWidth,
                          zoom: optics.zoom,
                          split: 0.2 * Math.max(0, optics.dispersion ?? 0.6),
                          shine: optics.rimShine,
                      }
                    : undefined
            const outward = bezel && bezel.bend < 0 ? Math.ceil(-bezel.bend) + 2 : 0

            const padX = Math.max(8, Math.ceil(reach - w / 2 + 2), melt, beside, outward)
            const padTop = Math.max(10, Math.ceil(hy - h / 2 + 2), melt, Math.ceil(beside / 3), outward)
            const padBottom = Math.max(
                !cast ? padTop : Math.round(sh * Math.max(0.8, below + 0.08) + 4) + (beside ? 8 : 0),
                outward,
            )

            const unit = sh / DESIGN_HEIGHT
            const pc = clamp(press.x)
            const bevel = lerp(DESIGN_HEIGHT * 0.42, 62, pc)
            const radius = corner === null ? 999 : corner * (hy / (h / 2))
            const each = corners ? corners.map((r) => r * (hy / (h / 2))) : undefined
            const strength = Math.max(clamp(optics.light ?? 1, 0, 3), 1e-4)
            const rect = host.getBoundingClientRect()

            return {
                left: -padX - host.clientLeft,
                top: -padTop - host.clientTop,
                width: w + 2 * padX,
                height: h + padTop + padBottom,
                unit,
                cx: padX + w / 2,
                cy: padTop + h / 2,
                hx: (w / 2) * k + grow * growX.x,
                hy,
                radius,
                corners: each,
                bodyX: 0,
                bevel: (corner === null ? bevel : Math.min(bevel, (radius / unit) * 1.2)) * Math.max(0.05, optics.bevel ?? 1),
                band: corner === null ? undefined : bevel * 0.35 * Math.max(0.05, optics.bendDepth ?? 1),
                shadow: (0.12 * lerp(0.55, 1, pc) * Math.max(0, optics.shadow ?? 1)) / strength,
                shadowSoftness: 34 * lerp(0.6, 1, pc) * Math.max(0.05, optics.shadowSoftness ?? 1),
                shadowOffset: 22 * lerp(0.5, 1, pc) * Math.max(0, optics.shadowOffset ?? 1),
                shadowFlush: optics.shadowFlush,
                strength,
                tune: {
                    rim: optics.rim,
                    rimWidth: optics.rimWidth,
                    fresnel: optics.fresnel,
                    inner: optics.inner,
                    reflection: optics.reflection,
                    caustic: optics.caustic,
                    mirror: optics.mirror,
                    bendCurve: optics.bendCurve,
                    bendDepth: optics.bendDepth,
                    saturation: optics.saturation,
                    frostEdge: optics.frostEdge,
                },
                color: mixRgb(color[0], color[1], colorT),
                border: border ? border[0] : undefined,
                borderAlpha,
                borderWidth: optics.borderWidth,
                outline: outline ? { ...outline, width: Math.max(0, optics.outlineWidth ?? 1) } : undefined,
                surface,
                edgeClear: 0.2,
                cursorLight: optics.cursorLight ?? true,
                pointerLight: true,
                refraction: {
                    paint: (back) => pintarFondo(back, padX, padTop, padBottom),
                    refract: lerp(44, 37, pc) * Math.max(0, optics.refraction ?? 1),
                    magnify: Math.max(0, optics.magnify ?? 0),
                    dispersion: Math.max(0, optics.dispersion ?? 0.12),
                    blurCenter: Math.max(0, optics.clearBlur ?? 0.35),
                    blurEdge: Math.max(0, optics.clearBlurEdge ?? 2.2),
                    frost: clamp(darkGlass ? (optics.dark?.tint ?? tint) : tint),
                    blur,
                    blurMix: optics.frostMix,
                    radial: optics.bendMode === 'radial' ? 0.065 * Math.max(0, optics.refraction ?? 1) : undefined,
                    bezel,
                },
                screenX: rect.left + rect.width / 2,
                screenY: rect.top + rect.height / 2,
                scale: rect.width / Math.max(w, 1e-3),
            }
        },
        drawn: () => {
            if (ready) {
                return
            }

            ready = true
            host.dataset.vidrioListo = ''
        },
        lost: () => {
            desmontar()
        },
    }

    const marcar = () => {
        view.dirty = true
        motor.wake()
    }

    const bloqueado = () => host.matches(":disabled, [aria-disabled='true']")
    const onDown = () => {
        if (!swell || bloqueado()) {
            return
        }

        pressed = true
        motor.wake()
    }
    const onUp = () => {
        pressed = false
        motor.wake()
    }
    const onEnter = (e) => {
        if (!swell || e.pointerType !== 'mouse' || bloqueado()) {
            return
        }

        hovered = true
        marcar()
    }
    const onLeave = () => {
        pressed = false
        hovered = false
        marcar()
    }

    host.addEventListener('pointerdown', onDown)
    host.addEventListener('pointerup', onUp)
    host.addEventListener('pointercancel', onUp)
    host.addEventListener('pointerenter', onEnter)
    host.addEventListener('pointerleave', onLeave)

    const io = new IntersectionObserver(([entrada]) => {
        enPantalla = entrada.isIntersecting
        view.visible = enPantalla && permitidoAhora
        marcar()
    })
    io.observe(host)

    // Estado del sitio que habilita el vidrio (p. ej. `.nav-condensada` en un ancestro): se
    // resuelve con el selector de `data-vidrio-cuando` o el de la variante, y se revisa cuando
    // cambia la clase del host o de cualquiera de sus ancestros.
    let vigia = null

    if (selectorCuando !== null) {
        vigia = new MutationObserver(() => {
            const activo = permitido()

            if (activo === permitidoAhora) {
                return
            }

            permitidoAhora = activo
            capa.style.display = activo ? '' : 'none'
            view.visible = enPantalla && activo

            if (activo) {
                page.stale = true
                view.repaint = true
            }

            marcar()
        })

        for (let ancestro = host; ancestro; ancestro = ancestro.parentElement) {
            vigia.observe(ancestro, { attributes: true, attributeFilter: ['class'] })
        }
    }

    const ro = new ResizeObserver(marcar)
    ro.observe(host)

    const mo = new MutationObserver(marcar)
    mo.observe(host, {
        childList: true,
        attributes: true,
        attributeFilter: [
            'class',
            'disabled',
            'aria-pressed',
            'aria-checked',
            'aria-selected',
            'aria-expanded',
            'data-state',
            'data-vidrio',
        ],
    })

    // Al hacer scroll no cambian tamaños ni colores: solo se repinta la foto del fondo.
    const onScroll = (e) => {
        const box = e.target instanceof Element ? e.target : null

        if (!box) {
            page.scrolled = true
        } else if (box.contains(host)) {
            page.stale = true
        } else {
            const a = box.getBoundingClientRect()
            const b = canvas.getBoundingClientRect()

            if (!(a.right > b.left && a.left < b.right && a.bottom > b.top && a.top < b.bottom)) {
                return
            }
        }

        view.repaint = true
        motor.wake()
    }

    addEventListener('scroll', onScroll, { passive: true, capture: true })

    try {
        motor.add(view)
    } catch {
        capa.remove()
        delete host.dataset.vidrioVariante
        removeEventListener('scroll', onScroll, { capture: true })
        return null
    }

    function desmontar() {
        if (!montados.has(host)) {
            return
        }

        montados.delete(host)
        motor.remove(view)
        clearTimeout(page.timer)
        io.disconnect()
        ro.disconnect()
        mo.disconnect()
        vigia?.disconnect()
        removeEventListener('scroll', onScroll, { capture: true })
        host.removeEventListener('pointerdown', onDown)
        host.removeEventListener('pointerup', onUp)
        host.removeEventListener('pointercancel', onUp)
        host.removeEventListener('pointerenter', onEnter)
        host.removeEventListener('pointerleave', onLeave)
        delete host.dataset.vidrioListo
        delete host.dataset.vidrioTono
        delete host.dataset.vidrioVariante
        host.style.scale = ''

        if (aisloAqui) {
            host.style.isolation = ''
        }
        ctx.clearRect(0, 0, canvas.width, canvas.height)
        capa.remove()
    }

    const control = {
        desmontar,
        despertar: () => {
            page.stale = true
            marcar()
        },
    }

    montados.set(host, control)

    return control
}

/**
 * Monta el vidrio en todos los elementos con `data-vidrio` de la raíz y queda
 * observando el DOM: monta los que aparezcan (Alpine, diálogos) y desmonta los
 * que se quiten.
 *
 * @param {ParentNode} [raiz]
 */
export function montarTodos(raiz = document) {
    const montar = (el) => {
        if (el instanceof HTMLElement && el.hasAttribute('data-vidrio')) {
            montarVidrio(el)
        }
    }

    if (raiz instanceof HTMLElement && raiz.hasAttribute('data-vidrio')) {
        montar(raiz)
    }

    raiz.querySelectorAll?.('[data-vidrio]').forEach(montar)

    if (montarTodos.observador) {
        return
    }

    const observador = new MutationObserver((mutaciones) => {
        for (const mutacion of mutaciones) {
            if (mutacion.type === 'attributes') {
                montar(mutacion.target)
                continue
            }

            for (const nodo of mutacion.addedNodes) {
                if (!(nodo instanceof Element)) {
                    continue
                }

                if (nodo.hasAttribute('data-vidrio')) {
                    montar(nodo)
                }

                nodo.querySelectorAll('[data-vidrio]').forEach(montar)
            }

            for (const nodo of mutacion.removedNodes) {
                if (!(nodo instanceof Element)) {
                    continue
                }

                montados.get(nodo)?.desmontar()
                nodo.querySelectorAll('[data-vidrio]').forEach((el) => montados.get(el)?.desmontar())
            }
        }
    })

    observador.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['data-vidrio'],
    })

    montarTodos.observador = observador

    const despertarTodos = () => {
        document.querySelectorAll('[data-vidrio]').forEach((el) => montados.get(el)?.despertar())
    }

    // Cambio de tema claro/oscuro del sitio (data-tema): se releen colores y fondo.
    const observadorTema = new MutationObserver(despertarTodos)
    observadorTema.observe(document.documentElement, { attributes: true, attributeFilter: ['data-tema', 'class'] })

    // Pestaña oculta: el motor pausa (engine.ts deja de pedir frames); al volver se marca todo sucio.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            despertarTodos()
        }
    })
}

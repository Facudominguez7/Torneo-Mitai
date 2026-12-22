// Inicio: ficha del equipo elegido y hoja para elegirlo.
import { guardarEquipo, leerEquipo, pedirEquipo, pintarColor, rutaEscudo } from './equipo'
import { normalizar, ponerCategoria } from './listados'

const CLAVE_DETALLE = 'mitai_equipo_detalle'

function nodo(etiqueta, atributos = {}, ...hijos) {
    const elemento = document.createElement(etiqueta)
    for (const [clave, valor] of Object.entries(atributos)) {
        if (valor === null || valor === undefined) continue
        if (clave === 'al') elemento.addEventListener('click', valor)
        else elemento.setAttribute(clave, valor)
    }
    elemento.append(...hijos.flat().filter((hijo) => hijo !== null && hijo !== undefined))
    return elemento
}

const boton = (texto, al, clase = '') => nodo('button', { type: 'button', class: `ce-vidrio ce-pildora ${clase}`.trim(), al }, texto)

function escudo(foto) {
    const imagen = nodo('img', { class: 'ce-escudo', src: rutaEscudo(foto), alt: '', loading: 'lazy' })
    imagen.addEventListener('error', () => { imagen.src = rutaEscudo(null) }, { once: true })
    return imagen
}

const abrirPlanilla = (url) => () => window.dispatchEvent(new CustomEvent('ce-planilla', { detail: url }))

function filaPartido(partido) {
    const signo = Math.sign(partido.goles_local - partido.goles_visitante)
    const contenido = [
        nodo('span', { class: `ce-local${signo < 0 ? ' ce-pierde' : ''}` }, nodo('span', { class: 'ce-nombre' }, partido.local), escudo(partido.foto_local)),
        nodo('span', { class: 'ce-resultado' }, nodo('b', {}, `${partido.goles_local} - ${partido.goles_visitante}`), nodo('small', {}, partido.dia), partido.penales ? nodo('small', {}, `Pen. ${partido.penales}`) : null),
        nodo('span', { class: `ce-visitante${signo > 0 ? ' ce-pierde' : ''}` }, escudo(partido.foto_visitante), nodo('span', { class: 'ce-nombre' }, partido.visitante)),
    ]
    return nodo('li', {}, partido.planilla
        ? nodo('button', { type: 'button', class: 'ce-fila ce-partido', al: abrirPlanilla(partido.planilla) }, contenido, nodo('span', { class: 'sr-only' }, 'Ver planilla'))
        : nodo('div', { class: 'ce-fila ce-partido' }, contenido))
}

function seccion(titulo, lateral, cuerpo) {
    return nodo('section', { class: 'ce-seccion' }, nodo('header', {}, nodo('h2', {}, titulo), lateral), cuerpo)
}

function tabla(filas) {
    const celda = (valor, clase) => nodo('td', { class: clase }, String(valor))
    const fila = (puesto) => nodo('tr', { class: puesto.propio ? 'ce-propio' : null },
        celda(puesto.posicion),
        nodo('td', {}, nodo('span', { class: 'ce-equipo' }, escudo(puesto.foto), puesto.equipo)),
        celda(puesto.puntos, 'ce-puntos'),
        celda(puesto.jugados),
        celda((puesto.diferencia > 0 ? '+' : '') + puesto.diferencia))
    const titulos = nodo('tr', {},
        nodo('th', { scope: 'col' }, nodo('span', { class: 'sr-only' }, 'Puesto')),
        ['Equipo', 'Pts', 'PJ', 'DG'].map((titulo) => nodo('th', { scope: 'col' }, titulo)))
    return nodo('div', { class: 'ce-lista' }, nodo('table', { class: 'ce-tabla' },
        nodo('caption', { class: 'sr-only' }, 'Posiciones del grupo'), nodo('thead', {}, titulos), nodo('tbody', {}, filas.map(fila))))
}

function goleadores(filas) {
    return nodo('ol', { class: 'ce-lista' }, filas.map((fila, indice) => nodo('li', {}, nodo('div', { class: 'ce-fila ce-goleador' },
        nodo('span', { class: 'ce-orden' }, String(indice + 1)),
        escudo(fila.foto),
        nodo('span', {}, nodo('strong', {}, fila.jugador), nodo('small', {}, fila.equipo)),
        nodo('b', {}, String(fila.goles))))))
}

export function iniciarInicio() {
    const portada = document.getElementById('ce-equipo')
    const hoja = document.getElementById('ce-elegir')
    if (!portada || !hoja) return

    const pregunta = portada.firstElementChild
    const detalle = document.getElementById('ce-equipo-detalle')
    const equipos = JSON.parse(document.getElementById('ce-equipos')?.textContent || '[]')
    const { edicion } = portada.dataset
    const buscador = document.getElementById('ce-elegir-buscar')
    const lista = document.getElementById('ce-elegir-lista')
    const vacio = document.getElementById('ce-elegir-vacio')
    const mismo = (uno, otro) => uno.nombre === otro?.nombre && (!otro.idCategoria || String(uno.idCategoria) === String(otro.idCategoria))
    const nombreCategoria = (id) => equipos.find((equipo) => String(equipo.idCategoria) === String(id))?.nombreCategoria
    const cambiar = () => boton('Cambiar', abrir)

    function preguntar() {
        portada.replaceChildren(pregunta)
        detalle.replaceChildren()
    }

    function ficha(equipo, foto, lineas, acciones) {
        portada.replaceChildren(nodo('div', { class: 'ce-equipo-ficha' },
            escudo(foto),
            nodo('small', {}, 'Tu equipo'),
            nodo('h1', {}, equipo.nombre),
            lineas.filter(Boolean).map((linea) => nodo('p', {}, linea)),
            nodo('div', { class: 'ce-acciones' }, acciones)))
    }

    async function cargar() {
        const equipo = leerEquipo()
        if (!equipo || !edicion) return preguntar()

        const conocido = equipos.find((item) => mismo(item, equipo))
        const guardado = recordar(equipo)
        if (guardado) {
            mostrar(equipo, guardado)
        } else {
            ficha(equipo, conocido?.foto, ['Cargando sus partidos…'], [cambiar()])
            detalle.replaceChildren()
        }

        let datos
        try {
            datos = await pedirEquipo(equipo, edicion, true)
        } catch {
            if (guardado) return
            return ficha(equipo, conocido?.foto, ['No pudimos cargar sus datos. Revisá tu conexión.'], [boton('Reintentar', cargar, 'ce-destacado'), cambiar()])
        }
        if (!mismo(equipo, leerEquipo())) return
        if (!datos.disponible) {
            recordar(equipo, null)
            detalle.replaceChildren()
            return ficha(equipo, conocido?.foto, ['No participa en esta edición.'], [cambiar()])
        }

        if (JSON.stringify(datos) === JSON.stringify(guardado)) return
        recordar(equipo, datos)
        mostrar(equipo, datos)
    }

    /** Última respuesta del equipo elegido: al abrir la app se muestra enseguida, mientras llega la nueva. */
    function recordar(equipo, datos) {
        const clave = [edicion, equipo.idCategoria ?? '', equipo.nombre].join(':')
        try {
            if (datos !== undefined) localStorage.setItem(CLAVE_DETALLE, JSON.stringify({ clave, datos }))
            const guardado = JSON.parse(localStorage.getItem(CLAVE_DETALLE) ?? 'null')
            return guardado?.clave === clave ? guardado.datos : null
        } catch {
            return null
        }
    }

    function mostrar(equipo, datos) {
        const { idCategoria, foto } = datos.equipo
        pintarColor(foto)
        ponerCategoria(idCategoria)
        mostrarDatos(equipo, datos, nombreCategoria(idCategoria))
    }

    function mostrarDatos(equipo, { equipo: { foto, idCategoria }, posicion, proximo, links, detalle: { ultimos, tabla: puestos, goleadores: maximos } }, categoria) {
        const ubicacion = posicion
            ? `${posicion.posicion}° de ${posicion.total}${categoria ? ` en ${categoria}` : ''}, con ${posicion.puntos} puntos`
            : categoria
        const siguiente = proximo && `Próximo: ${proximo.esLocal ? 'vs' : 'de visita ante'} ${proximo.rival}, ${[proximo.horario, proximo.cancha].filter(Boolean).join(', ')}`
        ficha(equipo, foto, [ubicacion, siguiente], [
            ultimos[0]?.planilla ? boton('Último partido', abrirPlanilla(ultimos[0].planilla), 'ce-destacado') : null,
            cambiar(),
            boton('Quitar', () => { guardarEquipo(null); preguntar() }),
        ])

        const enlace = (href, texto) => nodo('a', { href }, texto)
        const forma = nodo('span', { class: 'ce-forma', role: 'img', 'aria-label': `Últimos resultados, del más nuevo al más viejo: ${ultimos.map((partido) => partido.resultado).join(', ')}` },
            [...ultimos].reverse().map((partido) => nodo('i', { class: partido.resultado }, partido.resultado)))
        const rutaGoleadores = `/tabla-de-goleadores?${new URLSearchParams({ idEdicion: edicion, idCategoria: idCategoria ?? '' })}`
        const secciones = [
            ultimos.length
                ? seccion('Últimos partidos', forma, nodo('ul', { class: 'ce-lista' }, ultimos.slice(0, 4).map(filaPartido), nodo('li', {}, nodo('a', { class: 'ce-fila ce-acceso', href: links.fixture }, 'Todos sus partidos', document.querySelector('.ce-acceso .ce-icono')?.cloneNode(true)))))
                : seccion('Partidos', null, nodo('p', { class: 'ce-vacio' }, 'Todavía no jugó en esta edición.')),
            puestos.length ? seccion('Posiciones', enlace(links.tabla, 'Ver tabla'), tabla(puestos)) : null,
            maximos.length ? seccion('Goleadores', enlace(rutaGoleadores, 'Ver todos'), goleadores(maximos)) : null,
        ]
        detalle.replaceChildren(...secciones.filter(Boolean))
    }

    function listar() {
        const consulta = normalizar(buscador.value.trim())
        const elegido = leerEquipo()
        const coincidencias = equipos.filter((equipo) => normalizar(`${equipo.nombre} ${equipo.nombreCategoria ?? ''}`).includes(consulta))
        lista.replaceChildren(...coincidencias.map((equipo) => nodo('li', {}, nodo('button', {
            type: 'button',
            class: `ce-fila ce-opcion${mismo(equipo, elegido) ? ' ce-propio' : ''}`,
            al: () => { guardarEquipo(equipo); hoja.close(); scrollTo(0, 0); cargar() },
        }, escudo(equipo.foto), nodo('strong', {}, equipo.nombre), nodo('small', {}, equipo.nombreCategoria ?? '')))))
        lista.hidden = coincidencias.length === 0
        vacio.hidden = coincidencias.length > 0
    }

    function abrir() {
        buscador.value = ''
        listar()
        hoja.showModal()
    }

    document.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-ce-elegir]')) {
            evento.preventDefault()
            abrir()
        } else if (evento.target === hoja || evento.target.closest('[data-ce-cerrar]')) {
            hoja.close()
        }
    })
    buscador.addEventListener('input', listar)
    if (location.hash === '#elegir-equipo') {
        history.replaceState(null, '', location.pathname + location.search)
        abrir()
    }
    cargar()
}

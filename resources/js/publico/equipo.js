// Equipo elegido y su color, guardados en el navegador.
const CLAVE_EQUIPO = 'mitai_equipo_seguido'
const CLAVE_COLOR = 'mitai_equipo_color'
const CLAVE_ORIGEN = 'mitai_equipo_color_origen'
const LADO = 24

const guardar = (clave, valor) => {
    try {
        if (valor === null) localStorage.removeItem(clave)
        else localStorage.setItem(clave, valor)
    } catch {
        // Sin almacenamiento la elección vale hasta recargar.
    }
}

const leer = (clave) => {
    try {
        return localStorage.getItem(clave)
    } catch {
        return null
    }
}

export const rutaEscudo = (foto) => foto ? `/fotos/equipos/chicos/${encodeURIComponent(foto)}.webp` : '/logo-mitai.webp'

export function leerEquipo() {
    try {
        const equipo = JSON.parse(leer(CLAVE_EQUIPO) ?? 'null')
        return equipo?.nombre ? equipo : null
    } catch {
        return null
    }
}

export function guardarEquipo(equipo) {
    guardar(CLAVE_EQUIPO, equipo ? JSON.stringify({ nombre: equipo.nombre, idCategoria: equipo.idCategoria ?? null }) : null)
    if (!equipo) pintarColor(null)
}

const mostrar = (imagen) => {
    document.querySelector('#ce-fondo i')?.style.setProperty('background-image', imagen ? `url(${imagen})` : '')
}

/** Reduce el escudo a una miniatura: el navegador la amplía desenfocada como fondo. */
export async function pintarColor(foto) {
    if (!foto) {
        guardar(CLAVE_COLOR, null)
        guardar(CLAVE_ORIGEN, null)
        mostrar(null)
        return
    }
    if (leer(CLAVE_ORIGEN) === foto && leer(CLAVE_COLOR)) return

    const imagen = new Image()
    imagen.src = rutaEscudo(foto)
    try {
        await imagen.decode()
        const lienzo = document.createElement('canvas')
        lienzo.width = lienzo.height = LADO
        const contexto = lienzo.getContext('2d')
        // Los escudos sin fondo se apoyan en el celeste de la marca.
        contexto.fillStyle = '#9BD3E2'
        contexto.fillRect(0, 0, LADO, LADO)
        contexto.drawImage(imagen, 0, 0, LADO, LADO)
        const miniatura = lienzo.toDataURL('image/png')
        guardar(CLAVE_COLOR, miniatura)
        guardar(CLAVE_ORIGEN, foto)
        mostrar(miniatura)
    } catch {
        // Escudo inexistente: quedan los colores de la marca.
    }
}

/**
 * Con mala señal un pedido puede quedar trabado mucho tiempo: se corta y se repite, cada vez con más paciencia.
 * Sin caché del navegador: si no, el segundo pedido espera al primero.
 */
async function pedirSinTrabarse(url, esperas = [3000, 8000, 15000]) {
    const [espera, ...restantes] = esperas
    const corte = new AbortController()
    const reloj = setTimeout(() => corte.abort(), espera)
    try {
        return await fetch(url, { headers: { Accept: 'application/json' }, signal: corte.signal, cache: 'no-store' })
    } catch (error) {
        if (!corte.signal.aborted || !restantes.length) throw error
        return pedirSinTrabarse(url, restantes)
    } finally {
        clearTimeout(reloj)
    }
}

export async function pedirEquipo(equipo, idEdicion, detalle = false) {
    const parametros = new URLSearchParams({ nombre: equipo.nombre, idEdicion })
    if (equipo.idCategoria) parametros.set('idCategoria', equipo.idCategoria)
    if (detalle) parametros.set('detalle', '1')
    const respuesta = await pedirSinTrabarse(`/equipo-seguido?${parametros}`)
    if (!respuesta.ok) throw new Error(`equipo-seguido ${respuesta.status}`)
    return respuesta.json()
}

/** Quien eligió equipo con el diseño anterior llega sin color guardado: se pide una vez. */
export async function iniciarColor() {
    const equipo = leerEquipo()
    const idEdicion = document.getElementById('nav-principal')?.dataset.edicion
    if (!equipo || !idEdicion || leer(CLAVE_COLOR) || document.getElementById('ce-equipo')) return
    try {
        const datos = await pedirEquipo(equipo, idEdicion)
        if (datos.disponible) await pintarColor(datos.equipo.foto)
    } catch {
        // Sin conexión: quedan los colores de la marca.
    }
}

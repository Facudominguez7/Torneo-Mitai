// Listados: fila del equipo elegido, filtros que se envían solos y búsqueda.
export const normalizar = (texto) => (texto ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')

const PARAMETRO = {
    fixture: 'idCategoria',
    'tabla-posiciones': 'idCategoria',
    'tabla-goleadores': 'idCategoria',
    'tabla-vallas': 'idCategoria',
    'instancias-finales': 'categoria',
}

/** Las secciones del inicio abren directo en la categoría del equipo elegido. */
export function ponerCategoria(idCategoria) {
    if (!idCategoria) return
    document.querySelectorAll('[data-ce-seccion]').forEach((enlace) => {
        const parametro = PARAMETRO[enlace.dataset.ceSeccion]
        if (!parametro) return
        const url = new URL(enlace.href)
        url.searchParams.set(parametro, idCategoria)
        enlace.href = url
    })
}

function buscarGoleadores(formulario) {
    const resultados = document.getElementById('ce-goleadores-resultados')
    const estado = document.getElementById('ce-goleadores-estado')
    let espera
    let pedido

    async function actualizar(url) {
        pedido?.abort()
        pedido = new AbortController()
        const { signal } = pedido
        resultados.setAttribute('aria-busy', 'true')
        try {
            const respuesta = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal })
            if (!respuesta.ok) throw new Error(String(respuesta.status))
            resultados.innerHTML = await respuesta.text()
            history.replaceState(null, '', url)
            estado.hidden = true
        } catch {
            if (signal.aborted) return
            estado.textContent = 'No pudimos actualizar el listado. Revisá tu conexión e intentá de nuevo.'
            estado.hidden = false
        }
        resultados.setAttribute('aria-busy', 'false')
    }

    const enviar = () => {
        const campos = [...new FormData(formulario)].filter(([, valor]) => valor !== '')
        actualizar(`${formulario.action}?${new URLSearchParams(campos)}`)
    }
    formulario.addEventListener('input', (evento) => {
        clearTimeout(espera)
        espera = setTimeout(enviar, evento.target.tagName === 'SELECT' ? 0 : 300)
    })
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault()
        clearTimeout(espera)
        enviar()
    })
}

function filtrarEnPagina(campo) {
    const lista = document.querySelector(campo.dataset.ceFiltrar)
    const aviso = document.querySelector('[data-ce-sin-coincidencias]')
    campo.form.addEventListener('submit', (evento) => {
        if (document.activeElement === campo) evento.preventDefault()
    })
    campo.addEventListener('input', () => {
        const consulta = normalizar(campo.value.trim())
        let visibles = 0
        lista?.querySelectorAll('[data-ce-texto]').forEach((fila) => {
            fila.hidden = !normalizar(fila.dataset.ceTexto).includes(consulta)
            if (!fila.hidden) visibles++
        })
        if (lista) lista.hidden = visibles === 0
        if (aviso) aviso.hidden = visibles > 0
    })
}

export function iniciarListados(equipo) {
    const resultados = document.getElementById('ce-goleadores-resultados')
    if (equipo) {
        const marcar = () => document.querySelectorAll('[data-ce-equipo]').forEach((fila) => fila.classList.toggle('ce-propio', fila.dataset.ceEquipo === equipo.nombre))
        marcar()
        if (resultados) new MutationObserver(marcar).observe(resultados, { childList: true })
    }

    document.querySelectorAll('[data-ce-enviar]').forEach((control) => control.addEventListener('change', () => control.form.submit()))
    document.querySelectorAll('[data-ce-filtrar]').forEach(filtrarEnPagina)

    const formulario = document.getElementById('ce-goleadores-filtros')
    if (formulario) buscarGoleadores(formulario)

    // La fecha elegida puede quedar fuera de la vista en la tira horizontal.
    document.querySelectorAll('.ce-segmento').forEach((tira) => {
        const actual = tira.querySelector('[aria-current]')
        if (actual) tira.scrollLeft = actual.offsetLeft - tira.offsetLeft - (tira.clientWidth - actual.offsetWidth) / 2
    })
}

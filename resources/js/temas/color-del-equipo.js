// Entrada JS del tema color-del-equipo: color del escudo, equipo del inicio y
// comportamiento de los controles de vidrio. Las páginas funcionan sin este archivo.
import { iniciarColor, leerEquipo } from './color-del-equipo/equipo'
import { iniciarInicio } from './color-del-equipo/inicio'
import { iniciarListados } from './color-del-equipo/listados'
import { iniciarVidrio } from './color-del-equipo/vidrio'

function iniciar() {
    iniciarVidrio()
    iniciarColor()
    iniciarListados(leerEquipo())
    iniciarInicio()
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar, { once: true })
} else {
    iniciar()
}

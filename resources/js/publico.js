// Entrada JS del sitio público: color del escudo, equipo del inicio y
// comportamiento de los controles de vidrio. Las páginas funcionan sin este archivo.
import { iniciarColor, leerEquipo } from './publico/equipo'
import { iniciarInicio } from './publico/inicio'
import { iniciarListados } from './publico/listados'
import { iniciarMenu } from './publico/menu'
import { iniciarVidrio } from './publico/vidrio'

function iniciar() {
    iniciarVidrio()
    iniciarColor()
    iniciarListados(leerEquipo())
    iniciarInicio()
    iniciarMenu()
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar, { once: true })
} else {
    iniciar()
}

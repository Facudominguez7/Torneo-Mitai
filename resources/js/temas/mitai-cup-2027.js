// Entrada JS del tema mitai-cup-2027 (S10): mejora con liquid glass los elementos
// que el tema marca con `data-vidrio`. Sin WebGL2 no hace nada y queda el CSS del tema.
import { montarTodos } from './mitai-cup-2027/vidrio-liquido/vidrio'

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => montarTodos(), { once: true })
} else {
    montarTodos()
}

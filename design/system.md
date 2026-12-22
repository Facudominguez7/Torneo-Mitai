# Design System — Torneo Mitai

Sincronizado desde las fuentes del proyecto (read-only). Cada valor listado proviene textualmente de los archivos fuente; nada fue inventado.

## Fuentes de diseño leídas

| Fuente | Qué se extrajo |
| --- | --- |
| `resources/css/app.css` | Tokens `:root`, tema dual `--tm-*`, tokens `--pa-*`, patrones de componente y movimiento |
| `resources/css/admin/admin.css` | Paleta heredada del panel (`:root`) |
| `resources/css/publico.css` | Tokens y reglas del sitio público |
| `tailwind.config.js` | Familias tipográficas, escalas `oro`/`bronce`, colores semánticos, keyframes y animaciones |
| `resources/views/head.blade.php` | Declaración de la fuente Barlow (pesos 400/500/600/700) |

## Tipografía

| Token | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `font-sans` | `Barlow`, fallback `defaultTheme.fontFamily.sans` | Todo el sitio | `tailwind.config.js` (`theme.extend.fontFamily.sans`) |
| `Barlow` | pesos `400`, `500`, `600`, `700` | Tipografía del proyecto | `resources/views/head.blade.php` |
| `font-family: ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | Datos vivos (horarios, marcadores, posiciones, goles, fechas) | `resources/css/app.css` |

Nota para artboards: los mockups no cargan fuentes remotas; aproximan Barlow con la pila del sistema (`system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`).

## Logo e identidad

| Variante | Archivo | Dimensiones | Fuente |
| --- | --- | --- | --- |
| Logo principal | `public/fotos/Logo_Mitai_SinFondo.png` | `498×501` PNG RGBA (fondo transparente) | `resources/views/layouts/navigation.blade.php`, `resources/views/head.blade.php` |
| Alta resolución | `public/fotos/Logo_Mitai_SinFondo1.png` | `1280×1198` PNG RGBA | `public/fotos/` |
| Crest Mita'í Cup (diseño) | `design/mitai-cup/assets/logo-mitai-cup-crest.webp` | Copia derivada del JPEG `~/Descargas/WhatsApp Image 2026-12-13 at 1.43.26 PM.jpeg` | Brief `odd/tasks/mitai-cup-diseno.md` (S4) |

Uso real en el proyecto:

| Contexto | Uso | Fuente |
| --- | --- | --- |
| Navegación del portal | `<img>` `40×40` (`h-10 w-10`) + wordmark "TORNEO MITAI": `14px`/`600`, mayúsculas, `tracking-[0.3em]`, `text-white/60` | `resources/views/layouts/navigation.blade.php` |
| Favicon y apple-touch-icon | El mismo `Logo_Mitai_SinFondo.png` | `resources/views/head.blade.php` |
| Header de emails | Logo inline al inicio del header | `vendor/mail/html/header.blade.php` |
| Fallback de escudos de equipos | Imagen por defecto vía `onerror` cuando el equipo no tiene foto | `resources/views/layouts/campeones.blade.php`, `resources/views/layouts/tabla-vallas.blade.php` |

Lockup de navegación (valores reales del código):

```
[Logo 40×40]  TORNEO MITAI   ← 14px / 600 / uppercase / letter-spacing 0.3em / rgba(255,255,255,.6)
```

Reglas propuestas (no extraídas de código; marcar como convención a acordar):

- Mantener el logo cuadrado: nunca estirar, rotar ni teñir; el PNG transparente funciona sobre fondo oscuro y claro sin recolorar.
- Tamaño mínimo en UI: `24px`; tamaño de navegación: `40px`.
- En los artboards de `design/` se embebe una copia reducida a `128px` en base64 para mantenerlos autocontenidos.

## Colores de marca (portal)

Variables crudas en `resources/css/app.css` `:root`, expuestas como `primary`, `secondary`, `brand.*` en `tailwind.config.js`:

| Token | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `--brand-navy` | `14 75 94` | Color primario de marca (canales RGB) | `resources/css/app.css` |
| `--brand-teal` | `42 109 129` | Color secundario de marca (canales RGB) | `resources/css/app.css` |
| `--brand-gold` | `247 242 128` | Acento dorado claro (canales RGB) | `resources/css/app.css` |
| `--brand-navy-deep` | `8 47 59` | Navy profundo (fondos) | `resources/css/app.css` |
| `--brand-teal-light` | `155 211 226` | Teal claro | `resources/css/app.css` |
| `--color-primary` | `rgb(14, 75, 94)` | Primario en vistas del panel | `resources/css/app.css` |
| `--color-secondary` | `rgb(42, 109, 129)` | Secundario en vistas del panel | `resources/css/app.css` |
| `--color-gold` | `rgb(247, 242, 128)` | Dorado en vistas del panel | `resources/css/app.css` |
| `primary` | `rgb(var(--brand-navy) / <alpha-value>)` | Alias Tailwind | `tailwind.config.js` |
| `secondary` | `rgb(var(--brand-teal) / <alpha-value>)` | Alias Tailwind | `tailwind.config.js` |
| `brand.navy` | `rgb(var(--brand-navy) / <alpha-value>)` | Alias Tailwind | `tailwind.config.js` |
| `brand.teal` | `rgb(var(--brand-teal) / <alpha-value>)` | Alias Tailwind | `tailwind.config.js` |
| `brand.gold` | `rgb(var(--brand-gold) / <alpha-value>)` | Alias Tailwind | `tailwind.config.js` |
| `brand.navy-deep` | `rgb(var(--brand-navy-deep) / <alpha-value>)` | Alias Tailwind | `tailwind.config.js` |
| `brand.teal-light` | `rgb(var(--brand-teal-light) / <alpha-value>)` | Alias Tailwind | `tailwind.config.js` |

## Tema semántico dual (portal)

Fuente de todas las filas: `resources/css/app.css` (`:root`, `:root[data-tema="claro"]` y `:root[data-tema="oscuro"]`); los alias indicados están en `tailwind.config.js` (`colors.tema`). Canales RGB se consumen como `rgb(var(--tm-*) / <alpha-value>)`; los valores `rgba`, `#FFFFFF`, opacidad y sombra son valores completos, no canales.

Sin atributo, claro es el valor base. `data-tema="claro"` fuerza claro y `data-tema="oscuro"` fuerza oscuro; la CSS actual no cambia el tema según `prefers-color-scheme`. El control vigente alterna claro y oscuro; la CSS no define su persistencia.

| Token | Claro | Oscuro | Rol / alias | Fuente |
| --- | --- | --- | --- | --- |
| `--tm-fondo` | `255 255 255` | `8 47 59` | Fondo / `tema.fondo` | `resources/css/app.css` |
| `--tm-tinta` | `8 47 59` | `255 255 255` | Texto / `tema.tinta` | `resources/css/app.css` |
| `--tm-dim` | `8 47 59` | `235 244 248` | Texto secundario / `tema.dim` | `resources/css/app.css` |
| `--tm-linea` | `8 47 59` | `255 255 255` | Bordes / `tema.linea` | `resources/css/app.css` |
| `--tm-fila` | `14 75 94` | `255 255 255` | Filas / `tema.fila` | `resources/css/app.css` |
| `--tm-superficie` | `14 75 94` | `0 0 0` | Superficie / `tema.superficie` | `resources/css/app.css` |
| `--tm-superficie-bg` | `rgba(14, 75, 94, .055)` | `rgba(0, 0, 0, .35)` | Fondo de superficie / `tema.superficie-bg` | `resources/css/app.css` |
| `--tm-fila-bg` | `rgba(14, 75, 94, .05)` | `rgba(255, 255, 255, .06)` | Fondo de fila / `tema.fila-bg` | `resources/css/app.css` |
| `--tm-fila-hover-bg` | `rgba(14, 75, 94, .09)` | `rgba(255, 255, 255, .12)` | Hover de fila | `resources/css/app.css` |
| `--tm-acento` | `42 109 129` | `155 211 226` | Acento / `tema.acento` | `resources/css/app.css` |
| `--tm-panel-borde` | `8 47 59` | `255 204 51` | Borde del panel / `tema.panel-borde` | `resources/css/app.css` |
| `--tm-panel-bg` | `#FFFFFF` | `rgba(255, 255, 255, .06)` | Superficie del panel | `resources/css/app.css` |
| `--tm-campo-fondo` | `8 47 59` | `255 255 255` | Fondo del campo / `tema.campo-fondo` | `resources/css/app.css` |
| `--tm-campo-tinta` | `255 255 255` | `18 38 63` | Texto del campo / `tema.campo-tinta` | `resources/css/app.css` |
| `--tm-velo` | `255 255 255` | `8 47 59` | Velo / `tema.velo` | `resources/css/app.css` |
| `--perfil-error` | `180 35 24` | `252 165 165` | Error en perfil | `resources/css/app.css` (`.perfil`) |
| `--suscripcion-error` | `180 35 24` | `252 165 165` | Error en suscripción | `resources/css/app.css` (`.suscripcion-avisos`) |
| `--legal-mono` | `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | Pila mono de legales | `resources/css/app.css` (`.legal`) |

## Guías de layout

Fuente: `resources/css/app.css` (`:root` de guías y bloque `pointer: coarse`) y `resources/css/publico.css`. Aplica la guía de *layout* de Apple (https://developer.apple.com/design/human-interface-guidelines/layout) a la web.

| Token | Valor | Uso |
| --- | --- | --- |
| `--guia-margen` | `min(1rem, 5vw)`; `1.5rem` desde 640 px | Margen lateral de todas las páginas públicas |
| `--guia-izq` / `--guia-der` | `max(var(--guia-margen), env(safe-area-inset-*))` | Margen que además libra la muesca o la isla |
| `--guia-util` | `64rem` en el sitio público (`publico.css`); `72rem` de base | Ancho útil del contenido y de la barra |
| `--guia-ancho` | `--guia-util` más los dos márgenes | `max-width` de los contenedores |
| `--guia-pie` | `5rem` | Espacio al final del contenido |

Reglas:

- Una página pública nueva usa estos tokens; no fija márgenes ni anchos propios.
- Los tamaños de texto van en `rem` y nunca por debajo de `.6875rem` (11 px). El texto de las barras fijas puede tener un tope en `vw`.
- Los fondos llegan al borde de la pantalla; el texto y los controles quedan dentro del área segura.
- En teléfono apaisado (`max-height: 31.25em`) las pestañas usan una sola fila, con el ícono al lado del texto.
- En pantallas táctiles los controles miden 44 px de alto (`2.75rem`). Con mouse se conserva la densidad compacta.
- `tests/Feature/LayoutGuiaTest.php` y `tests/Feature/Panel/LayoutPanelTest.php` fijan estas reglas.

## Escalas de posición (torneo)

| Token | DEFAULT | 50 | 100 | 300 | 500 | 700 | 900 | Fuente |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `oro` | `#FFD700` | `#FFF9E6` | `#FFF2CC` | `#FFD966` | `#FFBF00` | `#997300` | `#332600` | `tailwind.config.js` |
| `bronce` | `#CD7F32` | `#FBF0E6` | `#F6E0CC` | `#E2A266` | `#CD7F32` | `#7B4C1E` | `#29190A` | `tailwind.config.js` |

Valores restantes de las escalas (`tailwind.config.js`): `oro` 200 `#FFE699`, 400 `#FFCC33`, 600 `#CC9900`, 800 `#664D00`; `bronce` 200 `#ECC199`, 400 `#D88333`, 600 `#A46528`, 800 `#523314`.

Uso histórico: campeones → oro; subcampeones → plata/gris; tercer puesto Mitai → bronce (convención de `resources/views/layouts/campeones.blade.php`).

## Sitio público: Color del equipo (`resources/css/publico.css`)

Liquid Glass según Apple. Es el único diseño del sitio público, para todas las ediciones. `publico.css` se carga después de `app.css` y nunca en `/Panel`; el comportamiento está en `resources/js/publico/`.

| Token | Claro | Oscuro | Uso |
| --- | --- | --- | --- |
| `--ce-lienzo` | `#F2F5F9` | `#0B1222` | Fondo de la página |
| `--ce-sup` | `#FFFFFF` | `#19233A` | Listas, tablas y tarjetas (siempre opacas) |
| `--ce-tinta` / `--ce-tinta2` | `#10192E` / `#5A6375` | `#FFFFFF` / `#B4BDCD` | Texto principal / secundario |
| `--ce-enlace` | `#084A7E` | `#5CC8E8` | Enlaces |
| `--ce-acento` | `#0A6FB8` | `#0A6FB8` | Acción principal, con texto blanco |
| `--ce-propio` | `rgb(10 111 184 / .1)` | `rgb(0 180 216 / .17)` | Fila del equipo elegido |
| `--ce-r` | `1.625rem` | `1.625rem` | Radio de las superficies |
| `--vidrio-fondo` | `rgb(255 255 255 / .42)` | `rgb(30 42 68 / .42)` | Relleno del vidrio |
| `--vidrio-opaco` | `rgb(255 255 255 / .84)` | `rgb(27 38 62 / .88)` | Menús y opción «Vidrio más opaco» |
| `--vidrio-hoja` | `rgb(242 245 249 / .9)` | `rgb(11 18 34 / .9)` | Hojas (elegir equipo, planilla) |

Reglas:

- `.ce-vidrio` va solo en lo que flota: barra, pestañas, botones de la portada, menús y hojas. El contenido usa `--ce-sup`. No se apila vidrio sobre vidrio.
- El color sale del escudo: una miniatura de 24 px, desenfocada detrás de la portada (`#ce-fondo`). Sin equipo elegido se usan los celestes de la marca.
- Navegación: pestañas flotantes que se achican al bajar; desde `56.25em` (900 px) pasan a barra lateral. Los cortes van en `em` para que el texto muy grande use el diseño móvil.
- La refracción del borde (`--lente`) solo funciona en Chromium con mouse; en el teléfono, Safari y Firefox quedan el desenfoque y el filo de luz.
- El desenfoque se calcula en cada cuadro: va solo en controles fijos, menús y hojas, no en lo que se desplaza.
- Los escudos se piden en versión chica (`x-ce.escudo` y `rutaEscudo()`), nunca el original.
- Con `prefers-reduced-transparency` o `prefers-contrast: more` los controles son opacos y con borde. Con `prefers-reduced-motion` no hay animaciones.

## Panel de administración

| Token | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `panel.border` | `#e0e0e0` | Bordes de formularios del panel | `tailwind.config.js` |
| `panel.accent` | `#6A64F1` | Botones/acentos de formularios del panel | `tailwind.config.js` |
| `--light` | `#edf2f9` | Fondo claro del panel | `resources/css/admin/admin.css` |
| `--dark` | `#152e4d` | Sidebar/texto del panel | `resources/css/admin/admin.css` |
| `--darker` | `#12263f` | Variante más oscura | `resources/css/admin/admin.css` |
| `--color-green` | `#16a34a` | Estado éxito | `resources/css/admin/admin.css` |
| `--color-red` | `#dc2626` | Estado error/peligro | `resources/css/admin/admin.css` |
| `--color-yellow` | `#ca8a04` | Estado advertencia | `resources/css/admin/admin.css` |
| `--color-blue` | `#2563eb` | Paleta heredada del panel | `resources/css/admin/admin.css` |
| `--color-cyan` | `#0891b2` | Paleta heredada del panel | `resources/css/admin/admin.css` |
| `--color-teal` | `#0d9488` | Paleta heredada del panel | `resources/css/admin/admin.css` |
| `--color-fuchsia` | `#c026d3` | Paleta heredada del panel | `resources/css/admin/admin.css` |
| `--color-orange` | `#ea580c` | Paleta heredada del panel | `resources/css/admin/admin.css` |
| `--color-violet` | `#7c3aed` | Paleta heredada del panel | `resources/css/admin/admin.css` |

### Panel semántico vigente

Canales RGB de `resources/css/app.css` (`:root` y tema oscuro), alias `pa.*` en `tailwind.config.js`. Los tokens heredados de arriba no son la paleta de las pantallas migradas.

| Token | Claro | Oscuro | Rol | Fuente |
| --- | --- | --- | --- | --- |
| `--pa-fondo` | `243 244 246` | `8 47 59` | Fondo de página | `resources/css/app.css` |
| `--pa-superficie` | `255 255 255` | `14 75 94` | Secciones | `resources/css/app.css` |
| `--pa-elevada` | `255 255 255` | `14 75 94` | Superficie elevada | `resources/css/app.css` |
| `--pa-campo-fondo` | `255 255 255` | `8 47 59` | Fondo de campo | `resources/css/app.css` |
| `--pa-control-fondo` | `241 245 249` | `8 47 59` | Fondo de control | `resources/css/app.css` |
| `--pa-tinta` | `17 24 39` | `255 255 255` | Texto principal | `resources/css/app.css` |
| `--pa-tinta-media` | `51 65 85` | `255 255 255` | Texto medio | `resources/css/app.css` |
| `--pa-tinta-cuerpo` | `75 85 99` | `255 255 255` | Texto secundario | `resources/css/app.css` |
| `--pa-tinta-suave` | `107 114 128` | `255 255 255` | Texto suave | `resources/css/app.css` |
| `--pa-tinta-tenue` | `156 163 175` | `255 255 255` | Texto tenue | `resources/css/app.css` |
| `--pa-acento` | `42 109 129` | `155 211 226` | Acento | `resources/css/app.css` |
| `--pa-exito` | `5 150 105` | `255 255 255` | Éxito | `resources/css/app.css` |
| `--pa-peligro` | `220 38 38` | `255 255 255` | Peligro | `resources/css/app.css` |
| `--pa-resaltado` | `14 75 94` | `155 211 226` | Acción y foco | `resources/css/app.css` |
| `--pa-aviso-fondo` | `147 197 253` | `155 211 226` | Fondo de aviso | `resources/css/app.css` |
| `--pa-aviso-tinta` | `17 24 39` | `8 47 59` | Tinta de aviso | `resources/css/app.css` |
| `--pa-form-borde` | `224 224 224` | `155 211 226` | Borde de formulario | `resources/css/app.css` |
| `--pa-form-acento` | `106 100 241` | `155 211 226` | Acento de formulario | `resources/css/app.css` |
| `--pa-form-tinta` | `255 255 255` | `8 47 59` | Tinta de botón de formulario | `resources/css/app.css` |
| `--pa-tablero-inicio` | `29 78 216` | `14 75 94` | Tablero inicio | `resources/css/app.css` |
| `--pa-tablero-fin` | `14 116 144` | `8 47 59` | Tablero fin | `resources/css/app.css` |
| `--pa-tablero-leyenda` | `219 234 254` | `226 232 240` | Leyenda del tablero | `resources/css/app.css` |
| `--pa-tablero-foco` | `59 130 246` | `155 211 226` | Foco del tablero | `resources/css/app.css` |
| `--pa-tablero-accion` | `29 78 216` | `42 109 129` | Acción del tablero | `resources/css/app.css` |
| `--pa-tablero-accion-hover` | `30 64 175` | `8 47 59` | Hover de acción del tablero | `resources/css/app.css` |
| `--pa-linea` | `229 231 235` | `255 255 255` | Separadores | `resources/css/app.css` |
| `--pa-linea-alfa` | `1` | `.14` | Opacidad de separadores | `resources/css/app.css` |
| `--pa-linea-suave` | `226 232 240` | `255 255 255` | Separadores suaves | `resources/css/app.css` |
| `--pa-linea-suave-alfa` | `1` | `.10` | Opacidad de separadores suaves | `resources/css/app.css` |
| `--pa-campo-borde` | `209 213 219` | `255 255 255` | Borde de campo | `resources/css/app.css` |
| `--pa-campo-borde-alfa` | `1` | `.22` | Opacidad de borde de campo | `resources/css/app.css` |
| `--pa-contorno-control` | `203 213 225` | `155 211 226` | Contorno de control | `resources/css/app.css` |
| `--pa-fila-bg` | `249 250 251` | `255 255 255` | Fondo de fila | `resources/css/app.css` |
| `--pa-fila-bg-alfa` | `1` | `.06` | Opacidad de fila | `resources/css/app.css` |
| `--pa-fila-hover` | `243 244 246` | `255 255 255` | Hover de fila | `resources/css/app.css` |
| `--pa-fila-hover-alfa` | `1` | `.12` | Opacidad de hover de fila | `resources/css/app.css` |
| `--pa-velo-menu` | `15 23 42` | `8 47 59` | Velo de menú | `resources/css/app.css` |
| `--pa-velo-modal` | `2 6 23` | `8 47 59` | Velo de modal | `resources/css/app.css` |

## Espaciado

No hay una escala de espaciado personalizada en `tailwind.config.js`; se usa la escala estándar de Tailwind v3 y medidas explícitas de los componentes.

| Token / medida | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `gap` fixture | `.5rem` | Chips de fixture | `resources/css/app.css` |
| `padding` fixture compacto | `1.125rem 1.25rem` | Tarjeta compacta | `resources/css/app.css` |
| `--tg-ancho` / `--tg-alto` / `--tg-perilla` / `--tg-recorrido` | `58px` / `30px` / `24px` / `calc(var(--tg-ancho) - var(--tg-perilla) - 6px)` | Toggle de tema | `resources/css/app.css` |

## Radios

| Token / selector | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `rounded-2xl` | `1rem` | Cards/chips | `resources/views/welcome.blade.php` |
| `rounded-3xl` | `1.5rem` | Cards destacadas | `resources/views/welcome.blade.php` |
| `rounded-full` | `9999px` | Pills/CTAs | `resources/views/welcome.blade.php` |
| `rounded-md` | `.375rem` | Inputs/botones del panel (`@apply`) | `resources/css/app.css` |
| `.planilla-publica__hoja` | `1rem` (no definido; usa borde recto) | Hoja de planilla | `resources/css/app.css` |

## Sombras

| Token / valor | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `shadow` CTA destacada | `0 24px 60px -30px rgba(16,185,129,0.35)` | `safelist` de `tailwind.config.js` | `tailwind.config.js` |
| `shadow` CTA hover | `0 32px 70px -28px rgba(16,185,129,0.5)` | `safelist` de `tailwind.config.js` | `tailwind.config.js` |
| `--tm-sombra-panel` (claro) | `5px 5px 0 rgba(8, 47, 59, .1)` | Panel de home | `resources/css/app.css` |
| `--tm-sombra-panel` (oscuro) | `none` | Panel de home | `resources/css/app.css` |

## Movimiento

| Token / animación | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `metal-girar` | `4s linear infinite` | Borde metálico del login | `tailwind.config.js` |
| `metal-brillo` | `4.5s ease-in-out infinite` | Brillo del login | `tailwind.config.js` |
| `--tg-ancho` transición | `background .25s ease`, `transform .25s ease, box-shadow .25s ease` | Toggle de tema | `resources/css/app.css` |
| `acceso-bote` / `acceso-sacude` / `acceso-sube` | `.7s cubic-bezier(.3, .7, .4, 1)` / `.4s .3s both` / `.55s cubic-bezier(.2, .8, .2, 1) backwards` | Acceso | `resources/css/app.css` |
| `legal-entra` / `legal-sube` | `.45s ease-out backwards` / `.6s cubic-bezier(.2, .7, .2, 1) backwards` | Legales | `resources/css/app.css` |
| `perfil-bote` / `perfil-rueda` | `.5s ease` / `.8s cubic-bezier(.2, .7, .2, 1) backwards` | Perfil | `resources/css/app.css` |

## Componentes

### Planilla pública compartida

Fuente: `resources/css/app.css`, reglas `.planilla-publica` (fixture y finales). Es un patrón implementado, no una nueva escala global ni una propuesta para posiciones.

| Elemento | Valores y comportamiento existentes |
| --- | --- |
| Velo y hoja | Capa fija `z-index: 50`, velo `rgb(var(--brand-navy-deep) / .8)`; hoja centrada de `min(100%, 65.625rem)`, alto máximo `calc(100dvh - 2rem)`, borde `1px` de `--tm-linea` al `.2` y fondo `--tm-fondo`. |
| Cabecera | Padding `1.125rem 1.5rem`, separación `1rem`, borde inferior `2px` de `--tm-acento`; título `1.5rem`/`700`; cierre `2.75rem` cuadrado con foco `3px` y offset `2px`. |
| Contenido y equipos | Contenido con scroll vertical y padding `1.25rem 1.5rem 1.875rem`; equipos en dos columnas con gap `1.75rem`; rótulos y subtítulos `.75rem`/`700`, mayúsculas y tracking `.1em`. |
| Datos y estados | Tabla con padding de celda `.5625rem .3125rem`, borde inferior `1px`, primera y última columna en `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` y última alineada a derecha. Aviso y reporte usan `--tm-fila-bg` y borde izquierdo de acento `4px` y `3px`, respectivamente; estado con alto mínimo `12.5rem`. |
| Móvil | Hasta `700px`, hoja alineada abajo, sin padding exterior y alto máximo `94dvh`; cabecera y contenido con padding `1rem`, equipos en una columna con gap `1.25rem` y metadatos en columna. |

## Propuesta de lenguaje visual — dirección de arte (oct 2026)

> Propuesta derivada del brief de rediseño con identidad propia. No reemplaza los tokens de arriba: define **roles y reglas de uso**. Sujeta a aprobación del usuario; si se aprueba, se promueve a regla del sistema.

**Análisis de producto que la sustenta**

- **Propósito**: servicio de consulta del torneo (qué juega, cuándo, cómo quedó, quién va arriba). No es un producto SaaS: es la hoja de fixture del club, digitalizada.
- **Usuarios**: familias que siguen una categoría (mobile, visitas cortas los findes), delegados/clubes (tablas y goleadores), organización (panel aparte).
- **Jerarquía real**: partidos de la fecha → resultados → tablas/goleadores → historial → comunidad.

**Reglas de lenguaje visual**

| Regla | Decisión | Justificación |
| --- | --- | --- |
| Composición | Editorial asimétrica (columnas 7-8/4-5), contenido como filas y tablas, no cards uniformes | El contenido es tabular y jerárquico; evita la simetría repetitiva genérica. Referencias: Carbon (grilla/densidad), Primer (tipografía funcional), USWDS (claridad) |
| Bordes y radios | Filetes 1px; radios 2-6px máximo | El torneo vive de tablas: los bordes rectos leen "tabla", no "app de consumo" |
| Sombras | Ninguna o dura de 2-3px; prohibido el glow difuso | La sombra suave exagerada es el patrón genérico más reconocible |
| Tipografía de datos | Todo dato vivo (horarios, marcadores, posiciones, goles, fechas) en pila monoespaciada (`ui-monospace, ...`) | Firma visual "tablero de resultados" + alineación numérica real en columnas |
| Tipografía de display | Barlow 800 con tracking negativo leve; propuesta: sumar Barlow Condensed (Google Fonts, licencia abierta) para titulares de póster | Barlow ya es la fuente del proyecto y no está en el circuito genérico IA (Inter/Poppins) |
| Color funcional | `navy-deep` = tinta; blanco = papel en direcciones claras; `teal` = dato/enlace informativo; **oro reservado a acción primaria y logros** (con `bronce`); rojo solo estados | El oro pierde valor si se usa como decoración; prohibidos gradientes violeta/azul/rosa |
| Superficies | Sin glassmorphism, sin blur decorativo, sin blobs de fondo | Ninguno aporta a la tarea del usuario |
| Microinteracciones | Discretas y funcionales: subrayado que aparece, fondo de fila en hover, flecha que avanza | Nada que "flote"; movimiento solo si informa |
| Iconografía | SVG inline stroke 1.5-2px homogéneo; sin emojis como íconos | Coherencia y accesibilidad |
| Estados | Todo componente con hover, focus-visible (outline 3px), activo y vacío definidos | Calidad de servicio, no de demo |
| **Tema** | **Dual: sigue `prefers-color-scheme` del sistema y ofrece override manual (sistema → claro → oscuro)**. Ambos temas usan los mismos tokens de marca; en claro la tinta es `navy-deep` sobre papel blanco y el elemento focal (buscador) invierte a navy para conservar jerarquía | Requisito del usuario; el override manual cubre sistemas que no reflejan la preferencia real (aprobado oct 2026, artboard 06) |

Las tres direcciones del rediseño (`design/inicio-identidad-propia/`) aplican estas reglas con distinta estructura y superficie: clara editorial (01), oscura de estadio (02), póster tipográfico (03).

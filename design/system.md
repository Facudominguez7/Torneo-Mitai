# Design System — Torneo Mitai

Sincronizado desde las fuentes del proyecto (read-only). Cada valor listado proviene textualmente de los archivos fuente; nada fue inventado.

## Fuentes de diseño leídas

| Fuente | Qué se extrajo |
| --- | --- |
| `resources/css/app.css` | Tokens `:root`, tema dual `--tm-*`, tokens `--pa-*`, patrones de componente y movimiento |
| `resources/css/admin/admin.css` | Paleta heredada del panel (`:root`) |
| `resources/css/temas/mitai-cup-2027.css` | Tokens y reglas del tema Mitai Cup |
| `resources/css/temas/color-del-equipo.css` | Tokens y reglas del tema Color del equipo |
| `tailwind.config.js` | Familias tipográficas, escalas `oro`/`bronce`, colores semánticos, keyframes y animaciones |
| `resources/views/head.blade.php` | Declaración de la fuente Barlow (pesos 400/500/600/700) |

## Tipografía

| Token | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `font-sans` | `Barlow`, fallback `defaultTheme.fontFamily.sans` | Todo el sitio | `tailwind.config.js` (`theme.extend.fontFamily.sans`) |
| `Barlow` | pesos `400`, `500`, `600`, `700` | Tipografía del proyecto | `resources/views/head.blade.php` |
| `font-family: ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | Datos vivos (horarios, marcadores, posiciones, goles, fechas) | `resources/css/app.css` |

| Token tema Mitai Cup | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `--mc-display` | `"Liberation Sans Narrow", "Arial Narrow", "Roboto Condensed", "Archivo Narrow", "Helvetica Neue Condensed", system-ui, sans-serif` | Titulares de cartel | `resources/css/temas/mitai-cup-2027.css` |
| `--mc-ui` | `"Barlow", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` | Interfaz del tema | `resources/css/temas/mitai-cup-2027.css` |
| `--mc-mono` | `ui-monospace, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace` | Rótulos y datos del tema | `resources/css/temas/mitai-cup-2027.css` |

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

### Marca de agua del portal · convención aprobada

El fondo con el logo es parte durable del sistema de diseño del portal público, incluida la página web de baja de suscripción. No se aplica al panel, login ni emails; se oculta al imprimir. Mantener legibles los textos y controles por encima de la marca.

El componente `resources/views/components/marca-agua-portal.blade.php` usa `fotos/Logo_Mitai_SinFondo.png` como imagen decorativa (`aria-hidden` y `alt` vacío). Según `resources/css/app.css`, la imagen está fija y centrada en la ventana, sin desenfoque (`filter: none`), con ancho `min(760px, 95vw)` y altura automática. El contexto aislado y `z-index: -1` la sitúan detrás del contenido; `pointer-events: none` evita interferir con las interacciones. La opacidad `--tm-marca-agua` es `.17` en oscuro y `.08` en claro, siguiendo el tema del sistema o el override manual.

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
| `--tm-campo-borde` | `rgba(255, 255, 255, .4)` | `rgba(18, 38, 63, .3)` | Borde de campo | `resources/css/app.css` |
| `--tm-acento` | `42 109 129` | `155 211 226` | Acento / `tema.acento` | `resources/css/app.css` |
| `--tm-panel-borde` | `8 47 59` | `255 204 51` | Borde del panel / `tema.panel-borde` | `resources/css/app.css` |
| `--tm-panel-bg` | `#FFFFFF` | `rgba(255, 255, 255, .06)` | Superficie del panel | `resources/css/app.css` |
| `--tm-panel-brillo` | `rgba(14, 75, 94, .03)` | `rgba(255, 255, 255, .10)` | Brillo del panel | `resources/css/app.css` |
| `--tm-campo-fondo` | `8 47 59` | `255 255 255` | Fondo del campo / `tema.campo-fondo` | `resources/css/app.css` |
| `--tm-campo-tinta` | `255 255 255` | `18 38 63` | Texto del campo / `tema.campo-tinta` | `resources/css/app.css` |
| `--tm-velo` | `255 255 255` | `8 47 59` | Velo / `tema.velo` | `resources/css/app.css` |
| `--tm-brillo` | `rgba(255, 191, 0, .28)` | `rgba(255, 255, 255, .16)` | Brillo interactivo | `resources/css/app.css` |
| `--tm-marca-agua` | `.08` | `.17` | Opacidad de marca de agua | `resources/css/app.css` |
| `--tm-sombra-panel` | `5px 5px 0 rgba(8, 47, 59, .1)` | `none` | Sombra de panel | `resources/css/app.css` |
| `--tm-metal-borde` | `conic-gradient(from 0deg, #1f2d38, #c9d3dc, #3d4f5c, rgb(var(--brand-gold)), #e6ecf1, #2a3a46, #8a9aa8, #1f2d38)` | `conic-gradient(from 0deg, rgb(var(--brand-gold)), #2a6d81, #fff3c4, #5c7a89, rgb(var(--brand-gold)), #0e4b5e, #9bd3e2, rgb(var(--brand-gold)))` | Borde metálico | `resources/css/app.css` |
| `--fx-destacado` | `#997300` | `#FFCC33` | Dorado de texto en fixture | `resources/css/app.css` (`.fixture-tablero`) |
| `--perfil-error` | `180 35 24` | `252 165 165` | Error en perfil | `resources/css/app.css` (`.perfil`) |
| `--suscripcion-error` | `180 35 24` | `252 165 165` | Error en suscripción | `resources/css/app.css` (`.suscripcion-avisos`) |
| `--nav-capsula-ancho` | `min(60rem, calc(100% - 2rem))` | `min(60rem, calc(100% - 2rem))` | Ancho de la cápsula de navegación (móvil: `calc(100% - 1.5rem)`) | `resources/css/app.css` |
| `--legal-mono` | `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` | Pila mono de legales | `resources/css/app.css` (`.legal`) |

## Guías de layout

Fuente: `resources/css/app.css` (`:root` de guías, `.nav-fila`, `.nav-secciones` y bloque `pointer: coarse`). Aplica la guía de *layout* de Apple (https://developer.apple.com/design/human-interface-guidelines/layout) a la web.

| Token | Valor | Uso |
| --- | --- | --- |
| `--guia-margen` | `min(1rem, 5vw)`; `1.5rem` desde 640 px | Margen lateral de todas las páginas públicas |
| `--guia-izq` / `--guia-der` | `max(var(--guia-margen), env(safe-area-inset-*))` | Margen que además libra la muesca o la isla |
| `--guia-util` | `72rem`; `70.75rem` en el tema Mitai Cup | Ancho útil del contenido y de la barra |
| `--guia-ancho` | `--guia-util` más los dos márgenes | `max-width` de los contenedores |
| `--guia-pie` | `5rem` | Espacio al final del contenido |

Reglas:

- Una página pública nueva usa estos tokens; no fija márgenes ni anchos propios.
- Los tamaños de texto van en `rem` y nunca por debajo de `.6875rem` (11 px). El texto de las barras fijas puede tener un tope en `vw`.
- Los fondos llegan al borde de la pantalla; el texto y los controles quedan dentro del área segura.
- Con `max-height: 500px` (teléfono apaisado) la navegación pública usa una sola fila y el acceso pasa a dos columnas.
- En pantallas táctiles los controles miden 44 px de alto (`2.75rem`). Con mouse se conserva la densidad compacta.
- `tests/Feature/LayoutGuiaTest.php` y `tests/Feature/Panel/LayoutPanelTest.php` fijan estas reglas.

## Escalas de posición (torneo)

| Token | DEFAULT | 50 | 100 | 300 | 500 | 700 | 900 | Fuente |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `oro` | `#FFD700` | `#FFF9E6` | `#FFF2CC` | `#FFD966` | `#FFBF00` | `#997300` | `#332600` | `tailwind.config.js` |
| `bronce` | `#CD7F32` | `#FBF0E6` | `#F6E0CC` | `#E2A266` | `#CD7F32` | `#7B4C1E` | `#29190A` | `tailwind.config.js` |

Valores restantes de las escalas (`tailwind.config.js`): `oro` 200 `#FFE699`, 400 `#FFCC33`, 600 `#CC9900`, 800 `#664D00`; `bronce` 200 `#ECC199`, 400 `#D88333`, 600 `#A46528`, 800 `#523314`.

Uso histórico: campeones → oro; subcampeones → plata/gris; tercer puesto Mitai → bronce (convención de `resources/views/layouts/campeones.blade.php`).

## Tema Mitai Cup (`resources/css/temas/mitai-cup-2027.css`)

Fuente de todas las filas de esta sección: `resources/css/temas/mitai-cup-2027.css` (`:root, :root[data-tema="claro"]` y `:root[data-tema="oscuro"]`). El tema remapea los tokens vivos del sitio (`--tm-*` y `--brand-*`) mientras está cargado.

| Token | Claro | Oscuro | Uso |
| --- | --- | --- | --- |
| `--turquesa` | `#00B4D8` | `#00B4D8` | Paleta del tema (acento en oscuro) |
| `--oceano` | `#0A6FB8` | `#0A6FB8` | Acento principal en claro |
| `--sol` | `#FFD60A` | `#FFD60A` | Amarillo de la paleta |
| `--naranja` | `#FF7A1A` | `#FF7A1A` | Naranja de la paleta |
| `--noche` | `#10192E` | `#10192E` | Azul noche de la paleta |
| `--fondo` | `#FFFFFF` | `var(--noche)` | Fondo de página |
| `--lienzo` | `#F7F9FB` | `#0C1526` | Fondo de lienzo |
| `--superficie` | `#FFFFFF` | `rgba(255, 255, 255, .045)` | Superficies |
| `--tinta` | `var(--noche)` | `#FFFFFF` | Texto principal |
| `--tinta-2` | `rgba(16, 25, 46, .74)` | `rgba(255, 255, 255, .84)` | Texto secundario |
| `--tinta-3` | `rgba(16, 25, 46, .7)` | `rgba(255, 255, 255, .86)` | Texto terciario |
| `--linea` | `rgba(16, 25, 46, .12)` | `rgba(255, 255, 255, .14)` | Bordes sutiles |
| `--linea-fuerte` | `rgba(16, 25, 46, .24)` | `rgba(255, 255, 255, .3)` | Bordes fuertes |
| `--acento` | `var(--oceano)` | `var(--turquesa)` | Acento |
| `--realce` | `rgba(16, 25, 46, .035)` | `rgba(255, 255, 255, .06)` | Realce de filas |
| `--campo-fondo` | `#FFFFFF` | `#FFFFFF` | Fondo de campo |
| `--campo-tinta` | `var(--noche)` | `var(--noche)` | Texto de campo |
| `--cristal` | `linear-gradient(180deg, rgba(255, 255, 255, .92), rgba(255, 255, 255, .7))` | `linear-gradient(180deg, rgba(30, 42, 68, .9), rgba(16, 25, 46, .76))` | Superficie de vidrio (fallback CSS) |
| `--cristal-borde` | `rgba(16, 25, 46, .14)` | `rgba(255, 255, 255, .24)` | Borde de vidrio |
| `--cristal-luz` | `rgba(255, 255, 255, .95)` | `rgba(255, 255, 255, .34)` | Luz superior de vidrio |
| `--cristal-sombra` | `0 20px 44px -28px rgba(16, 25, 46, .6)` | `0 22px 48px -28px #000` | Sombra de vidrio |
| `--tab-fondo` | `rgba(255, 255, 255, .96)` | `rgba(16, 25, 46, .96)` | Fondo de tab bar |
| `--resorte` | `cubic-bezier(.34, 1.56, .64, 1)` | `cubic-bezier(.34, 1.56, .64, 1)` | Curva de resorte |
| `--resorte-suave` | `cubic-bezier(.22, 1, .36, 1)` | `cubic-bezier(.22, 1, .36, 1)` | Curva de resorte suave |
| `--collage-opacidad` | `.22` | `.30` | Opacidad del collage |
| `--tm-fondo` | `255 255 255` | `16 25 46` | Remapeo del token vivo |
| `--tm-tinta` | `16 25 46` | `255 255 255` | Remapeo del token vivo |
| `--tm-dim` | `16 25 46` | `255 255 255` | Remapeo del token vivo |
| `--tm-linea` | `16 25 46` | `255 255 255` | Remapeo del token vivo |
| `--tm-fila` | `10 111 184` | `0 180 216` | Remapeo del token vivo |
| `--tm-superficie` | `16 25 46` | `255 255 255` | Remapeo del token vivo |
| `--tm-superficie-bg` | `rgba(16, 25, 46, .035)` | `rgba(255, 255, 255, .045)` | Remapeo del token vivo |
| `--tm-fila-bg` | `rgba(16, 25, 46, .035)` | `rgba(255, 255, 255, .06)` | Remapeo del token vivo |
| `--tm-fila-hover-bg` | `rgba(16, 25, 46, .06)` | `rgba(255, 255, 255, .12)` | Remapeo del token vivo |
| `--tm-campo-borde` | `rgba(16, 25, 46, .14)` | `rgba(255, 255, 255, .24)` | Remapeo del token vivo |
| `--tm-acento` | `10 111 184` | `0 180 216` | Remapeo del token vivo |
| `--tm-panel-borde` | `16 25 46` | `255 255 255` | Remapeo del token vivo |
| `--tm-panel-bg` | `#FFFFFF` | `rgba(24, 36, 60, .86)` | Remapeo del token vivo |
| `--tm-panel-brillo` | `rgba(16, 25, 46, .03)` | `rgba(255, 255, 255, .06)` | Remapeo del token vivo |
| `--tm-campo-fondo` | `255 255 255` | `255 255 255` | Remapeo del token vivo |
| `--tm-campo-tinta` | `16 25 46` | `16 25 46` | Remapeo del token vivo |
| `--tm-metal-borde` | `conic-gradient(from 0deg, #1f2d38, #c9d3dc, #3d4f5c, #FFD60A, #e6ecf1, #2a3a46, #8a9aa8, #1f2d38)` | `conic-gradient(from 0deg, #FFD60A, #2a6d81, #fff3c4, #5c7a89, #FFD60A, #0e4b5e, #9bd3e2, #FFD60A)` | Remapeo del token vivo |
| `--tm-velo` | `255 255 255` | `16 25 46` | Remapeo del token vivo |
| `--tm-brillo` | `rgba(255, 214, 10, .28)` | `rgba(255, 255, 255, .16)` | Remapeo del token vivo |
| `--tm-marca-agua` | `.22` | `.30` | Remapeo del token vivo |
| `--tm-sombra-panel` | `0 20px 44px -28px rgba(16, 25, 46, .6)` | `none` | Remapeo del token vivo |
| `--brand-navy` | `16 25 46` | `16 25 46` | Marca remapeada |
| `--brand-teal` | `10 111 184` | `0 180 216` | Marca remapeada |
| `--brand-gold` | `255 214 10` | `255 214 10` | Marca remapeada |
| `--brand-navy-deep` | `16 25 46` | `16 25 46` | Marca remapeada |
| `--brand-teal-light` | `10 111 184` | `0 180 216` | Marca remapeada |
| `--vidrio-tinta` | `rgb(255, 214, 10)` (selector de edición) | `rgb(255, 214, 10)` | Tinte de vidrio por componente (fallbacks: `rgba(255, 255, 255, .66)` a `.9`, oscuro `rgba(16, 25, 46, .8–.88)`) |
| `--rc-u` | `calc((100vh - 190px) / 860)` | `calc((100vh - 190px) / 860)` | Unidad de escala del collage |
| `--vidrio-tono` (`data-vidrio-tono="light"` / `"dark"`) | n/a | n/a | Atributo que escribe el motor de vidrio para ajustar el contraste del texto |

## Tema Color del equipo (`resources/css/temas/color-del-equipo.css`)

Liquid Glass según Apple. Se elige por edición en el panel; las vistas están en `resources/views/temas/color-del-equipo/` y el comportamiento en `resources/js/temas/color-del-equipo/`.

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
- La refracción del borde (`--lente`) solo funciona en Chromium; en Safari y Firefox quedan el desenfoque y el filo de luz.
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
| `gap` selector de edición | `6px` | Separación rótulo/control | `resources/css/app.css` (`.tm-selector-edicion`) |
| `gap` barra de finales | `.75rem` | Filtros de finales | `resources/css/app.css` (`.finales-filtros form`) |
| `gap` fixture | `.5rem` | Chips de fixture | `resources/css/app.css` |
| `padding` fixture compacto | `1.125rem 1.25rem` | Tarjeta compacta | `resources/css/app.css` |
| `--tg-ancho` / `--tg-alto` / `--tg-perilla` / `--tg-recorrido` | `58px` / `30px` / `24px` / `calc(var(--tg-ancho) - var(--tg-perilla) - 6px)` | Toggle de tema | `resources/css/app.css` |
| Padding contenedor interior | `20px 24px 56px` | Páginas interiores del tema | `resources/css/temas/mitai-cup-2027.css` |
| `padding` cartel | `34px 56px 96px` | Home del tema | `resources/css/temas/mitai-cup-2027.css` |
| `padding` buscador home | `0 18px`, alto `60px` | Buscador del tema | `resources/css/temas/mitai-cup-2027.css` |
| `padding` banda interior | `30px 260px 32px 44px` | Cabecera de páginas interiores del tema | `resources/css/temas/mitai-cup-2027.css` |

## Radios

| Token / selector | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `rounded-2xl` | `1rem` | Cards/chips | `resources/views/welcome.blade.php` |
| `rounded-3xl` | `1.5rem` | Cards destacadas | `resources/views/welcome.blade.php` |
| `rounded-full` | `9999px` | Pills/CTAs | `resources/views/welcome.blade.php` |
| `rounded-md` | `.375rem` | Inputs/botones del panel (`@apply`) | `resources/css/app.css` |
| `.tm-selector-disparador` | `999px` | Selector de edición | `resources/css/app.css` |
| `.tm-selector-lista` | `14px` | Lista del selector | `resources/css/app.css` |
| `.planilla-publica__hoja` | `1rem` (no definido; usa borde recto) | Hoja de planilla | `resources/css/app.css` |
| `.card` tema | `22px` | Cartel de home y banda | `resources/css/temas/mitai-cup-2027.css` |
| `.fila` (legales) | `8px` (foco) | Foco visible | `resources/css/temas/mitai-cup-2027.css` |

## Sombras

| Token / valor | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `shadow` CTA destacada | `0 24px 60px -30px rgba(16,185,129,0.35)` | `safelist` de `tailwind.config.js` | `tailwind.config.js` |
| `shadow` CTA hover | `0 32px 70px -28px rgba(16,185,129,0.5)` | `safelist` de `tailwind.config.js` | `tailwind.config.js` |
| `--tm-sombra-panel` (claro) | `5px 5px 0 rgba(8, 47, 59, .1)` | Panel de home | `resources/css/app.css` |
| `--tm-sombra-panel` (oscuro) | `none` | Panel de home | `resources/css/app.css` |
| `.tm-selector-lista` | `0 24px 50px -18px rgba(8, 47, 59, .55)` | Lista del selector | `resources/css/app.css` |
| `.nav-condensada .nav-capsula` | `0 1px 2px rgb(0 0 0 / .04), 0 12px 32px -16px rgb(var(--brand-navy-deep) / .45)` | Navegación condensada | `resources/css/app.css` |
| `--cristal-sombra` (claro) | `0 20px 44px -28px rgba(16, 25, 46, .6)` | Vidrio del tema | `resources/css/temas/mitai-cup-2027.css` |
| `--cristal-sombra` (oscuro) | `0 22px 48px -28px #000` | Vidrio del tema | `resources/css/temas/mitai-cup-2027.css` |
| `.cartel` | `0 30px 60px -40px rgba(16, 25, 46, .6), inset 0 0 0 1px rgba(255, 255, 255, .1)` | Cartel de home | `resources/css/temas/mitai-cup-2027.css` |
| `.banda` | `0 26px 54px -40px rgba(16, 25, 46, .65), inset 0 0 0 1px rgba(255, 255, 255, .1)` | Banda interior | `resources/css/temas/mitai-cup-2027.css` |

## Movimiento

| Token / animación | Valor | Uso | Fuente |
| --- | --- | --- | --- |
| `metal-girar` | `4s linear infinite` | Borde metálico del login | `tailwind.config.js` |
| `metal-brillo` | `4.5s ease-in-out infinite` | Brillo del login | `tailwind.config.js` |
| `--resorte` | `cubic-bezier(.34, 1.56, .64, 1)` | Resortes del tema | `resources/css/temas/mitai-cup-2027.css` |
| `--resorte-suave` | `cubic-bezier(.22, 1, .36, 1)` | Resortes del tema | `resources/css/temas/mitai-cup-2027.css` |
| `--tg-ancho` transición | `background .25s ease`, `transform .25s ease, box-shadow .25s ease` | Toggle de tema | `resources/css/app.css` |
| `mc-aparecer` | `.6s var(--resorte-suave) both` (delays `.08s`, `.16s`, `.24s`, `.36s`) | Entrada de home del tema | `resources/css/temas/mitai-cup-2027.css` |
| `mc-brotar` | `.85s var(--resorte-suave) both`, delay `.3s` | Decoración del cartel | `resources/css/temas/mitai-cup-2027.css` |
| `mc-desplegar` | `.34s var(--resorte) both` / `.32s var(--resorte) both` | Desplegables y sugerencias | `resources/css/temas/mitai-cup-2027.css` |
| `tm-aparecer3d` | `.7s cubic-bezier(.22, .68, .3, 1) both` | Entrada 3D de home | `resources/css/app.css` |
| `tm-baja3d` | `.4s cubic-bezier(.2, .7, .3, 1.1) both` | Cascada de sugerencias | `resources/css/app.css` |
| `goleadores-entrada` | `.4s ease-out both` (delays `.06s`, `.12s`) | Filas y podio de goleadores | `resources/css/app.css` |
| `posiciones-entrada` | `.42s ease-out both` (delays `.06s`, `.12s`, `.18s`) | Filas de posiciones | `resources/css/app.css` |
| `acceso-bote` / `acceso-rueda` / `acceso-sacude` / `acceso-sube` / `acceso-trazo` | `.7s cubic-bezier(.3, .7, .4, 1)` / `1.3s .35s cubic-bezier(.2, .8, .2, 1) backwards` / `.4s .3s both` / `.55s cubic-bezier(.2, .8, .2, 1) backwards` / `1.6s cubic-bezier(.6, 0, .2, 1) forwards` | Acceso | `resources/css/app.css` |
| `legal-entra` / `legal-sube` / `legal-trazo` | `.45s ease-out backwards` / `.6s cubic-bezier(.2, .7, .2, 1) backwards` / `1.4s ease-out backwards` | Legales | `resources/css/app.css` |
| `perfil-bote` / `perfil-rueda` | `.5s ease` / `.8s cubic-bezier(.2, .7, .2, 1) backwards` | Perfil | `resources/css/app.css` |
| `prefers-reduced-motion: reduce` | `animation: none !important; transition: none !important` en `.tm-home *` | Movimiento reducido del tema | `resources/css/temas/mitai-cup-2027.css` |
| `prefers-reduced-motion: no-preference` | Condiciona entradas y transiciones de goleadores, posiciones, fixture y home | Movimiento opcional | `resources/css/app.css`, `resources/css/temas/mitai-cup-2027.css` |

## Componentes

### Patrones implementados para home y fixture

Fuente: `resources/css/app.css`. Selector de edición: `gap` `6px`, padding `10px 44px 10px 18px`, radio `999px`, foco de `3px`; lista con radio `14px` y sombra `0 24px 50px -18px rgba(8, 47, 59, .55)`. En fixture, chips con altura mínima `2.25rem`, gap `.5rem`, radio `999px`; tarjeta compacta con padding `1.125rem 1.25rem`, radio `1rem` y separación `.875rem`. El estado activo usa `brand-teal-light` sobre `brand-navy-deep`; el buscador usa `--tm-fila-bg`, `--tm-acento` y `--tm-tinta`. Datos de fixture usan `ui-monospace, 'SF Mono', Menlo, Consolas, monospace`. Son ejemplos reales de espaciado y forma, no una escala global personalizada.

En el fixture, la barra compacta visible se fija debajo de la navegación con fondo `--tm-fondo`; sus botones tienen altura mínima `2.75rem`, separación `.5rem`, radio `999px` y foco `3px` con `--tm-acento`. Desde `640px` los botones de texto tienen ancho mínimo `10rem`; desde `1024px` el fixture usa columna de fechas `13.75rem`, separación `2rem` y dos columnas de partidos. En móvil (`max-width: 639px`), chips de `2.75rem` y buscador de `3rem`. La acción de planilla usa altura mínima `2rem`, radio `999px` y una variante no disponible con borde discontinuo. Fuente: `resources/css/app.css`.

### Ranking público de goleadores

Fuente: `resources/css/app.css`, selectores `.goleadores-*`. El fondo combina `--tm-fondo` con líneas de cancha `brand-teal` a baja opacidad. El podio usa `brand-navy-deep`, `brand-navy`, `brand-gold` y `brand-teal-light`, con borde redondeado de `1rem`; las cifras usan la pila monoespaciada del proyecto. Los filtros usan `--tm-fila-bg`, radio `1rem`, foco de `3px` y flecha con `--tm-acento`. En móvil hay barra compacta desde el inicio; en escritorio y tablet aparece al desplazar. Los botones compactos tienen altura mínima `2.75rem` y radio `999px`. Entrada y realce por mouse respetan movimiento reducido.

### Goleadores premiados

Fuente: `resources/css/app.css`, selectores `.premios-*`. Es un patrón implementado, no tokens nuevos ni una escala global. La sección tiene margen superior `2.625rem`; su título usa `clamp(1.375rem, 3vw, 1.625rem)` y borde `--tm-linea` al `.22`. El tablero dispone tres columnas con gap `1rem`. Las tarjetas alineadas a izquierda usan padding `1.375rem`, radio `1rem`, borde `--tm-linea` al `.22`, fondo `--tm-fila-bg` y tinta `--tm-tinta`. La categoría usa `--tm-acento`, `.75rem`/`700` y tracking `.08em`; el nombre usa `1.3125rem`/`700` y el detalle `.8125rem`.

El escudo circular mide `4.5rem`, con padding `.25rem`, fondo blanco y borde `2px` de `--brand-teal-light`. El estado vacío conserva borde, radio y fondo de la tarjeta, con padding `1.5rem`. Hasta `700px`, el tablero pasa a una columna y cada tarjeta organiza el escudo a la izquierda y el texto a la derecha, con gap `1rem`. En dispositivos con hover y sin preferencia de movimiento reducido, la tarjeta se eleva `4px` y el borde pasa a `--tm-acento` mediante transición de `.2s`.

### Tabla pública de posiciones

Fuente: `resources/css/app.css`, selectores `.posiciones-*`. El tablero usa fondo `--tm-fondo` con cuadrícula de `brand-teal` al `8%` cada `44px`, texto `--tm-tinta`, encabezado `brand-navy`, bordes `--tm-linea` al `22%` y filas `--tm-fila-bg`. Los filtros tienen altura mínima `2.75rem`, radio `999px` y acento `brand-teal-light`; el tablero usa datos monoespaciados. Los escudos se muestran sobre fondo blanco circular, con `2px` de padding, para conservar contraste. En móvil (hasta `700px`) quedan visibles puesto, equipo, puntos, jugados y diferencia; el resto se conserva accesible. Las filas se animan solo si no se solicita movimiento reducido.

### Planilla pública compartida

Fuente: `resources/css/app.css`, reglas `.planilla-publica` (fixture y finales). Es un patrón implementado, no una nueva escala global ni una propuesta para posiciones.

| Elemento | Valores y comportamiento existentes |
| --- | --- |
| Velo y hoja | Capa fija `z-index: 50`, velo `rgb(var(--brand-navy-deep) / .8)`; hoja centrada de `min(100%, 65.625rem)`, alto máximo `calc(100dvh - 2rem)`, borde `1px` de `--tm-linea` al `.2` y fondo `--tm-fondo`. |
| Cabecera | Padding `1.125rem 1.5rem`, separación `1rem`, borde inferior `2px` de `--tm-acento`; título `1.5rem`/`700`; cierre `2.75rem` cuadrado con foco `3px` y offset `2px`. |
| Contenido y equipos | Contenido con scroll vertical y padding `1.25rem 1.5rem 1.875rem`; equipos en dos columnas con gap `1.75rem`; rótulos y subtítulos `.75rem`/`700`, mayúsculas y tracking `.1em`. |
| Datos y estados | Tabla con padding de celda `.5625rem .3125rem`, borde inferior `1px`, primera y última columna en `ui-monospace, 'SF Mono', Menlo, Consolas, monospace` y última alineada a derecha. Aviso y reporte usan `--tm-fila-bg` y borde izquierdo de acento `4px` y `3px`, respectivamente; estado con alto mínimo `12.5rem`. |
| Móvil | Hasta `700px`, hoja alineada abajo, sin padding exterior y alto máximo `94dvh`; cabecera y contenido con padding `1rem`, equipos en una columna con gap `1.25rem` y metadatos en columna. |

### Ranking público de vallas

Fuente: `resources/css/app.css`, selectores `.vallas-*`. Usa los tokens semánticos de fondo, tinta, acento, borde y filas existentes; no añade colores. El contenido mide hasta `72rem`; filtros de altura mínima `2.75rem`, radio `999px` y foco `3px`. El podio usa tres columnas con gap `.875rem` y tarjetas de radio `1rem`; escudos de `2.5rem` sobre blanco. La tabla usa borde y radio `1rem`, datos monoespaciados y cabecera sobre `--tm-fila-bg`. Hasta `700px` el podio pasa a una columna y la categoría se presenta dentro de la celda del equipo. Las transiciones y desplazamientos de hover requieren `prefers-reduced-motion: no-preference`.

### Historial público de campeones

Fuente: `resources/css/app.css`, selectores `.campeones-*`. El contenido ocupa hasta `72rem`; la introducción separa título y selector con gap `1.5rem`. El selector usa alto mínimo `2.75rem`, radio `999px` y foco `3px`. Su menú tiene gap de flecha `1rem`, lista sólida con radio `14px` y opciones de alto mínimo `2.75rem` con gap `.75rem`.

Las copas mantienen jerarquía propia: Oro usa tarjeta navy profundo, borde superior de `4px` y escudo de `6.25rem` con borde dorado; Plata usa tarjeta navy y borde blanco de `3px`; Bronce usa borde `#cd7f32` de `2px`; Mita'í usa superficie y tinta semánticas. Las tarjetas se distribuyen en tres columnas con gap `1rem`; escudos normales de `5.25rem`. Hasta `700px` se pasa a una columna con escudos de `4.5rem`. El hover solo se anima sin preferencia de movimiento reducido. Las copas son divisiones independientes, no posiciones dentro de una sola copa.

### Barra pública, tab bar y legales

Fuente: `resources/css/app.css` (`.nav-capsula`, `.nav-condensada`, `.toggle-tema`, `.tabbar-movil`) y `resources/css/temas/mitai-cup-2027.css`.

| Elemento | Valores | Fuente |
| --- | --- | --- |
| `.nav-capsula` | fondo `rgb(var(--nav-fondo) / .94)`, borde `rgb(var(--nav-linea) / .14)`, radio `1rem` al condensarse, `backdrop-filter: blur(24px)` | `resources/css/app.css` |
| `.nav-condensada .nav-capsula` | ancho máximo `--nav-capsula-ancho`, `transform: translateY(.75rem)` | `resources/css/app.css` |
| `.nav-capsula` móvil (`max-width: 639px`) | fondo opaco `rgb(var(--nav-fondo))`, sin `backdrop-filter` | `resources/css/app.css` |
| `.toggle-tema` | pista `58px×30px`, perilla `24px`, radio `9999px` | `resources/css/app.css` |
| `.tabbar-movil a[aria-current="page"]` | claro `#8C6A00`, oscuro `#FFCC33` | `resources/css/temas/mitai-cup-2027.css` |
| `.cartel` | gradiente `#10192E 2%, #0C2545 44%, #0A6FB8 100%`, radio `22px` | `resources/css/temas/mitai-cup-2027.css` |
| `.banda` | gradiente `#10192E 2%, #0C2545 48%, #0A6FB8 100%`, radio `22px`, padding `30px 260px 32px 44px` | `resources/css/temas/mitai-cup-2027.css` |
| `.cristal` | `backdrop-filter: blur(20px) saturate(1.8)`, borde `1px solid var(--cristal-borde)` | `resources/css/temas/mitai-cup-2027.css` |
| Foco visible | `outline: 3px solid var(--turquesa); outline-offset: 2px; border-radius: 8px` | `resources/css/temas/mitai-cup-2027.css` |
| `.tm-selector-disparador` tema | fondo dorado `linear-gradient(180deg, rgba(255, 228, 92, .97), rgba(255, 214, 10, .94) 55%, rgba(242, 184, 0, .96))`, tinta `var(--noche)` | `resources/css/temas/mitai-cup-2027.css` |
| `.buscador` tema | alto `60px`, radio `14px`, fondo `linear-gradient(180deg, rgba(255, 255, 255, .97), rgba(255, 255, 255, .86))` | `resources/css/temas/mitai-cup-2027.css` |

## Desviación conocida (a sistematizar)

La home actual (`resources/views/welcome.blade.php`) usa acentos directos de la paleta default de Tailwind — `yellow-300`, `emerald-400`, `sky-400`, `rose-500` — en lugar de los tokens de marca. El amarillo de CTA (`#FDE047`) se aproxima a `oro-300/400` de la escala del sistema. Nuevos diseños deben usar los tokens declarados (`brand-*`, `oro-*`, `bronce-*`, `--mc-*`, `--turquesa`, `--oceano`, `--sol`, `--naranja`, `--noche`) y no introducir colores fuera del sistema.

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

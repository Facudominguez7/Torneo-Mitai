# Assets — Mitai Cup 2027 (ronda moderna)

Todos los recortes salen de `/home/facundo/Documentos/contenido marketing mitai/` (material de marketing, S8).
La carpeta de marketing no se modificó: los originales se leen y los derivados se escriben acá.

| Archivo | Tamaño | Uso |
|---|---|---|
| `logo-mitai-cup.webp` | 866×392 · 57 KB | Lockup horizontal completo (escudo + "Mita'í CUP — Torneo de fútbol infantil"), fondo blanco quitado. Se usa sobre placa blanca porque el wordmark tiene relleno oscuro. |
| `logo-roundel.webp` | 394×392 · 18 KB | Solo el escudo circular, fondo quitado. Se usa en las navs como marca reconocible. |
| `chico-remate.webp` | 412×708 · 24 KB | Chico jugador recortado pateando la pelota ("solo recortes, nunca la foto entera"). |

Total: 104 KB (límite pedido: 1,5 MB).

## Método de recorte (sin rembg)

`rembg[cpu]` no se pudo instalar en este equipo: el Python del sistema es 3.15 y
`scikit-image` (dependencia de rembg) no publica wheels para esa versión, así que pip intenta compilar
y falla. La alternativa autorizada en el brief ("usar las imágenes donde los chicos ya aparecen
recortados y aplicarle una máscara") fue la que se usó, con `Pillow` y `numpy` en un venv temporal
(`/tmp/rembg-venv`, fuera del repo):

1. **Logo** (`1.37.15 PM.jpeg`): el fondo es blanco puro. Se marca como fondo el blanco conectado al
   borde de la imagen (flood fill desde los cuatro lados) para *no* perforar los blancos internos del
   escudo; ese fondo pasa a alfa 0, se erosiona 1 px y se suaviza 0,6 px para matar el halo del JPEG.
2. **Chico** (`1.44.56 PM.jpeg`): la pieza original ya es un recorte con fondo negro puro. Se hace
   flood fill del negro conectado al borde, se erosiona 1 px y se desenfoca 0,8 px para quitar el
   reborde oscuro, y se recorta al bounding box con 10 px de aire.
3. Ambas piezas se exportan a WebP con canal alfa (calidad 86–90).

El resto del material (35 JPEG) son fotos y frames de video con fondos reales (tribuna, césped,
alambrado); no se usaron porque no se pueden recortar con calidad aceptable sin un modelo de
segmentación.

## Paleta usada (S3)

`#00B4D8` turquesa · `#0A6FB8` azul océano · `#FFD60A` amarillo sol · `#FFFFFF` blanco ·
`#10192E` azul noche · `#FF7A1A` naranja vibrante. No hay colores fuera de esa lista: los estados
(hover, superficies, bordes) se resuelven con transparencias de blanco y de azul noche.

### Corrección del recorte del chico (comentario b0wj8gxh)

El primer recorte tenía huecos en la cara (vincha) y en la pierna (media negra), porque la ropa oscura
quedaba conectada al fondo negro. Nuevo método: fondo = negro casi puro (max RGB < 6) conectado al borde,
calculado sobre la silueta engrosada 15 px para que no se "cuele" por canales finos; después el fondo
recupera solo el reborde oscuro (max RGB < 40) en hasta 7 px, se erosiona 1 px y se suaviza 0,8 px.
Resultado: 414×712, sin huecos internos.

### Recorte definitivo con IA (comentario 0f5dyn4z)

Se reemplazó la máscara por color por `rembg` (modelo `isnet-general-use`, con alpha matting) en un venv
con Python 3.12 (`/tmp/rembg312`, fuera del repo). Bordes suaves, sin huecos ni escalones. 414×718.

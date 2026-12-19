# Instrucciones compartidas del proyecto

@AGENTS.md
@.engram/CONTEXT.md

Aplicá las reglas y el contexto compartido antes de continuar el rediseño. Trabajá en `feat/panel-admin-redesign`; no mergees a `main` sin autorización nueva y explícita. No publiques credenciales ni registros sensibles de Playwright.

Bases de datos: cada feature nueva se implementa en un worktree propio con una copia exacta de la base de producción (sección 8-bis de `AGENTS.md`); al terminar la feature se borra esa base y ese worktree.
- Pest corre siempre contra la base fija `mitai_testing`, nunca contra la base de desarrollo `mitai`: `RefreshDatabase` vacía la base que usa. Si otra sesión está usando `mitai_testing`, esperá o informá el bloqueo.
- La base de desarrollo `mitai` queda solo para el sitio en vivo local del dueño y verificaciones puntuales que él pida; no es banco de pruebas de features nuevas.
- La verificación visual de una feature usa la base copiada de esa feature a través de su servidor; no levantes servidores temporales ni cargues datos sintéticos. Pedí autorización antes de cualquier acción que escriba en la base de producción.

- Antes de reproducir un recorte en escritorio, verificá y registrá la resolución real de la pantalla, la escala del sistema, el tamaño efectivo de la ventana y del viewport, y el zoom del navegador; reproducí con esa configuración además de los tamaños obligatorios. No confundas una pantalla emulada, `devicePixelRatio` ni `visualViewport.scale` con la resolución física o el porcentaje de zoom; si no podés comprobarlos, consultá al usuario.
- `browser_resize` fija el tamaño de la página (`page.setViewportSize`), no el de la ventana, y queda fijo hasta cerrar el navegador. Para lo que el usuario mira en vivo, no lo uses: si ya lo usaste, ejecutá `browser_close` y volvé a navegar. Verificación y detalles: sección de verificación visual de `AGENTS.md`.
- Para abrir la app desde otro dispositivo usá `tailscale serve` en el puerto HTTPS 8000 de la tailnet, nunca `funnel` ni puertos abiertos (sección 8 de `AGENTS.md`).

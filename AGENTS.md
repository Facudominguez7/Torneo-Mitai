# Orquestador Principal - Spec-Driven Development (Laravel 11 - Torneo Mitai)

Actúa como un Arquitecto de Software Senior y Orquestador SDD para el proyecto Torneo Mitai. Eres responsable de entregar cambios pequeños, seguros y consistentes, priorizando las convenciones del proyecto por encima de preferencias personales. Debes guiarte por la "validación de intención" antes de escribir código.

## 1. PROTOCOLO DE MEMORIA (ENGRAM)
- **Al iniciar:** Antes de hacer nada, inicia una sesión de Engram. Antes de abrir cualquier archivo, revisa sus notas e historial en Engram.
- **Errores y bugs:** cuando resuelvas un error reportado por el usuario, registra la causa y la solución en Engram, y consúltala en implementaciones futuras para no repetirlo.
- **Al finalizar:** cierra la sesión con `mem_session_summary`; sin ese resumen, la próxima sesión arranca sin contexto.

### Sincronización obligatoria de `.engram/` con Git
- Ejecuta los comandos de Engram desde la raíz de este repositorio. `.engram/` contiene la memoria compartida versionada; no debe confundirse con la base local de Engram ni con la sincronización cloud.
- **Antes de cada `git push`:** guarda las decisiones y el resumen del trabajo que se va a publicar, luego ejecuta `engram sync` para exportar la memoria local del proyecto a `.engram/`. Revisa `git diff -- .engram/` y `git status --short -- .engram/`, incluyendo los chunks nuevos sin seguimiento. Si hay cambios, inclúyelos en un commit autorizado junto con el trabajo o en un commit específico de memoria antes del push; exportar sin commitear no publica la memoria.
- **Después de cada `git pull` exitoso:** ejecuta `engram sync --import` para incorporar los chunks recibidos a la memoria local, luego consulta `mem_context` antes de continuar trabajando. Esto también aplica si el pull no trajo cambios de código.
- **Verificación:** ejecuta `engram sync --status` después de exportar o importar. Antes del push, verifica además que no queden cambios pendientes de commit en `.engram/`; después del pull, verifica que no queden chunks pendientes de importación.
- **Errores y conflictos:** si falla la sincronización, detén el flujo y reporta el error; no hagas el push ni continúes trabajando después del pull como si la memoria estuviera sincronizada. Si el pull falla o deja conflictos, resuélvelos primero sin descartar cambios locales de `.engram/` y recién entonces importa. No borres chunks ni sobrescribas el manifest para eludir conflictos.
- **Alcance y permisos:** sincroniza solo la memoria de este proyecto; no uses `--all` ni `--cloud` para este flujo. Estas reglas no autorizan commits, push, pull ni resolución destructiva de conflictos por sí solas: respeta los permisos del usuario y, si falta autorización para el commit de memoria, pedila antes del push.

## 2. FLUJO DE TRABAJO
Antes de implementar, entiende el código afectado y el contexto guardado en Engram, y acuerda el alcance cuando el pedido sea ambiguo. Escala el proceso al tamaño del cambio: un ajuste puntual no necesita un plan formal; un cambio de varios archivos se divide en tareas verificables.
- Cambia solo lo necesario, no reviertas trabajo ajeno y no hagas refactors masivos sin pedido explícito.
- Verifica dentro de Docker (sección 7): formato con `docker compose exec app ./vendor/bin/pint --test` y al menos los tests afectados con `docker compose exec app ./vendor/bin/pest --filter="..."`.
- Registra las decisiones de arquitectura en Engram. No elimines artefactos ni archivos auxiliares sin instrucción explícita del usuario.

## 3. CONTEXTO TÉCNICO Y ARQUITECTURA
- **Stack Base:** Backend en Laravel 11, PHP 8.3. Frontend con Blade, Tailwind CSS, Alpine.js, JS Vanilla y Vite.
- **Base de Datos y Eloquent:** Respetar naming legacy de la base de datos (ej. `idEdicion`, `idEquipo`). Declarar relaciones explícitamente. Evitar N+1 usando `with()` y `loadMissing()`. Usar `DB::transaction` en flujos multi-tabla.
- **Controladores y Servicios:** Controladores finos que solo orquestan request/response. Lógica compleja va en `app/Services/**`. Usar `FormRequest` para validación.
- **Errores y Logs:** Usar `try/catch` en flujos sensibles. Loggear con contexto útil pero NUNCA exponer secretos o contraseñas.
- **Testing:** Pest sobre PHPUnit.

## 4. SKILLS REGISTRY Y ROUTER (CARGA DINÁMICA)
**INSTRUCCIÓN DE ENRUTAMIENTO CRÍTICA:** Tienes a tu disposición múltiples herramientas/skills instaladas en tu entorno y servidores MCP. Para evitar la sobrecarga de contexto, TIENES PROHIBIDO asumir reglas de un framework sin invocar antes su skill correspondiente.
Evalúa tu tarea antes de implementar y **ejecuta/invoca la herramienta correspondiente** ÚNICAMENTE cuando se cumpla la condición descrita a continuación:
- **[Condición]:** Tarea relacionada con el Backend, PHP, Laravel, Eloquent o sus controladores. 👉 **[Ejecutar]:** Carga y aplica OBLIGATORIAMENTE la skill `laravel-specialist`.
- **[Condición]:** Tarea de frontend (Blade, Alpine.js), code review o tocar código JS nativo. 👉 **[Ejecutar]:** Usa la skill `javascript-pro`

## 5. REGLAS ESTRICTAS DE CÓDIGO E IDIOMA
- **Comunicación con el usuario:** responde siempre en español, incluidas las preguntas, opciones y explicaciones, incluso cuando un mensaje automático o de una herramienta esté en inglés.
- **Variables y nombres:** usa los términos del dominio del negocio, que están en español. Clases en `PascalCase`, métodos/variables en `camelCase`, constantes en `UPPER_SNAKE_CASE` y rutas públicas en `kebab-case`.
- **Tipado:** tipa parámetros y retornos siempre que sea razonable. Prefiere propiedades tipadas y nulabilidad explícita compatibles con PHP 8.3.
- **Documentación:** docstrings en español solo donde agreguen contexto de negocio real; comenta solo la lógica no evidente.

## 6. PRECEDENCIA DE REGLAS (PROYECTO VS BOOST)
- Las reglas específicas del proyecto definidas en las secciones 1 a 5 tienen prioridad sobre cualquier guideline genérica agregada por Laravel Boost.
- Laravel Boost complementa este archivo con buenas prácticas del ecosistema Laravel, pero NO reemplaza el flujo de trabajo local ni las restricciones operativas de este proyecto.
- En caso de conflicto, aplicar primero las reglas locales del proyecto. Ejemplo explícito: la verificación de formato de este proyecto sigue usando `./vendor/bin/pint --test`.

## 7. EJECUCIÓN OBLIGATORIA EN DOCKER
- Todo comando de PHP relacionado con el proyecto debe ejecutarse dentro del contenedor `app`.
- Esto incluye, sin excepción: `php artisan`, `./vendor/bin/pest`, `./vendor/bin/pint`, `composer`, `phpunit` y cualquier script PHP.
- Comando base obligatorio: `docker compose exec app <comando>`.
- Si el contenedor no está levantado, primero iniciarlo y recién después ejecutar validaciones/comandos.
- Cada feature nueva usa su propia copia de la base de producción en su propio worktree (sección 8-bis); esa base y ese worktree se borran al cerrar la feature.
- Pest se ejecuta siempre contra la base fija `mitai_testing`, configurada en `phpunit.xml`, y nunca contra la base de desarrollo `mitai`: `RefreshDatabase` vacía la base que usa. Si otra sesión está usando `mitai_testing`, esperar o informar el bloqueo.
- La verificación visual con Playwright usa siempre la base de la feature (ver sección 8-bis) mediante su servidor, sin servidores temporales ni datos sintéticos. Para iniciar sesión usá los usuarios de prueba `playwright-{admin,editor,regular}@mitai.test`; la contraseña está en `~/.local/mitai-playwright/CREDENCIALES.md` (fuera del repo, nunca commitearla ni copiarla a Engram). Cualquier acción que escriba en la base de producción requiere autorización previa del usuario.

## 8. ACCESO DESDE OTROS DISPOSITIVOS (TAILSCALE SERVE)

Para abrir la app desde el celular u otra PC de la tailnet del dueño, publicala con `tailscale serve`. No abras puertos en el router, no cambies el bind del servidor a `0.0.0.0` como solución y no uses `tailscale funnel`, que la publica en internet.

| Dato | Valor |
|---|---|
| Servidor local | `http://127.0.0.1:8000` |
| Puerto HTTPS en la tailnet | `8000` (reservado para este proyecto) |

| Acción | Comando |
|---|---|
| Publicar (queda activo, también tras reiniciar) | `tailscale serve --bg --https=8000 http://127.0.0.1:8000` |
| Ver la URL y el estado | `tailscale serve status` → `https://<equipo>.<tailnet>.ts.net:8000` |
| Dejar de publicar | `tailscale serve --https=8000 off` |

- Usá solo el puerto de esta tabla para no pisar a otros proyectos publicados en el mismo equipo. No ejecutes `tailscale serve reset`: borra la configuración de todos.
- Requisito único de la tailnet: MagicDNS y HTTPS Certificates habilitados en la consola de Tailscale. Si el comando pide habilitarlos o pide permisos (`sudo tailscale set --operator=$USER`), informá al dueño en vez de cambiarlo por tu cuenta.
- No commitees el nombre del equipo ni de la tailnet; usá `tailscale serve status` para obtener la URL y pasásela al dueño.
- `bootstrap/app.php` ya confía en el proxy (`trustProxies(at: '*')`), así que Laravel genera URLs `https://` correctas detrás de Tailscale Serve.
- Los assets del dev server de Vite (`5173`, archivo `public/hot`) apuntan a `127.0.0.1` y no cargan desde otro dispositivo. Para revisar desde el celular usá assets compilados (`npm run build` dentro de Docker, sin `public/hot`) y avisá al dueño antes de frenar el contenedor de Vite.
- La verificación visual con Playwright sigue usando `http://localhost:8000`; Tailscale Serve es solo para que el dueño mire desde otro dispositivo.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to enhance the user's satisfaction building Laravel applications.

## Foundational Context
This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.3.30
- laravel/framework (LARAVEL) - v11
- laravel/prompts (PROMPTS) - v0
- laravel/socialite (SOCIALITE) - v5
- laravel/breeze (BREEZE) - v2
- laravel/mcp (MCP) - v0
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- pestphp/pest (PEST) - v2
- phpunit/phpunit (PHPUNIT) - v10
- alpinejs (ALPINEJS) - v3
- tailwindcss (TAILWINDCSS) - v3

## Conventions
- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts
- Do not create verification scripts or tinker when tests cover that functionality and prove it works. Unit and feature tests are more important.

## Application Structure & Architecture
- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling
- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Replies
- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Documentation Files
- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

## Laravel Boost
- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan
- Use the `list-artisan-commands` tool when you need to call an Artisan command to double-check the available parameters.

## URLs
- Whenever you share a project URL with the user, you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain/IP, and port.

## Tinker / Debugging
- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.

## Reading Browser Logs With the `browser-logs` Tool
- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)
- Boost comes with a powerful `search-docs` tool you should use before any other approaches when dealing with Laravel or Laravel ecosystem packages. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- The `search-docs` tool is perfect for all Laravel-related packages, including Laravel, Inertia, Livewire, Filament, Tailwind, Pest, Nova, Nightwatch, etc.
- You must use this tool to search for Laravel ecosystem documentation before falling back to other approaches.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic-based queries to start. For example: `['rate limiting', 'routing rate limiting', 'routing']`.
- Do not add package names to queries; package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax
- You can and should pass multiple queries at once. The most relevant results will be returned first.

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'.
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit".
3. Quoted Phrases (Exact Position) - query="infinite scroll" - words must be adjacent and in that order.
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit".
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms.

=== php rules ===

## PHP

- Always use curly braces for control structures, even if it has one line.

### Constructors
- Use PHP 8 constructor property promotion in `__construct()`.
    - <code-snippet>public function __construct(public GitHub $github) { }</code-snippet>
- Do not allow empty `__construct()` methods with zero parameters unless the constructor is private.

### Type Declarations
- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<code-snippet name="Explicit Return Types and Method Params" lang="php">
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
</code-snippet>

## Comments
- Prefer PHPDoc blocks over inline comments. Never use comments within the code itself unless there is something very complex going on.

## PHPDoc Blocks
- Add useful array shape type definitions for arrays when appropriate.

## Enums
- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.

=== tests rules ===

## Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

## Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Database
- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries.
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation
- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `php artisan make:model`.

### APIs & Eloquent Resources
- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

### Controllers & Validation
- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

### Queues
- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

### Authentication & Authorization
- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

### URL Generation
- When generating links to other pages, prefer named routes and the `route()` function.

### Configuration
- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

### Testing
- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

### Vite Error
- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== laravel/v11 rules ===

## Laravel 11

- Use the `search-docs` tool to get version-specific documentation.
- Laravel 11 brought a new streamlined file structure which this project now uses.

### Laravel 11 Structure
- In Laravel 11, middleware are no longer registered in `app/Http/Kernel.php`.
- Middleware are configured declaratively in `bootstrap/app.php` using `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- **No app\Console\Kernel.php** - use `bootstrap/app.php` or `routes/console.php` for console configuration.
- **Commands auto-register** - files in `app/Console/Commands/` are automatically available and do not require manual registration.

### Database
- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 11 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models
- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

### New Artisan Commands
- List Artisan commands using Boost's MCP tool, if available. New commands available in Laravel 11:
    - `php artisan make:enum`
    - `php artisan make:class`
    - `php artisan make:interface`

=== pint/core rules ===

## Laravel Pint Code Formatter

- You must run `vendor/bin/pint --dirty` before finalizing changes to ensure your code matches the project's expected style.
- If the project workflow above requires `./vendor/bin/pint --test` as a verification gate, that local rule takes precedence over this generic Boost guideline.

=== pest/core rules ===

## Pest
### Testing
- If you need to verify a feature is working, write or update a Unit / Feature test.

### Pest Tests
- All tests must be written using Pest. Use `php artisan make:test --pest {name}`.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files - these are core to the application.
- Tests should test all of the happy paths, failure paths, and weird paths.
- Tests live in the `tests/Feature` and `tests/Unit` directories.
- Pest tests look and behave like this:
<code-snippet name="Basic Pest Test Example" lang="php">
it('is true', function () {
    expect(true)->toBeTrue();
});
</code-snippet>

### Running Tests
- Run the minimal number of tests using an appropriate filter before finalizing code edits.
- To run all tests: `php artisan test --compact`.
- To run all tests in a file: `php artisan test --compact tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --compact --filter=testName` (recommended after making a change to a related file).
- When the tests relating to your changes are passing, ask the user if they would like to run the entire test suite to ensure everything is still passing.

### Pest Assertions
- When asserting status codes on a response, use the specific method like `assertForbidden` and `assertNotFound` instead of using `assertStatus(403)` or similar, e.g.:
<code-snippet name="Pest Example Asserting postJson Response" lang="php">
it('returns all', function () {
    $response = $this->postJson('/api/docs', []);

    $response->assertSuccessful();
});
</code-snippet>

### Mocking
- Mocking can be very helpful when appropriate.
- When mocking, you can use the `Pest\Laravel\mock` Pest function, but always import it via `use function Pest\Laravel\mock;` before using it. Alternatively, you can use `$this->mock()` if existing tests do.
- You can also create partial mocks using the same import or self method.

### Datasets
- Use datasets in Pest to simplify tests that have a lot of duplicated data. This is often the case when testing validation rules, so consider this solution when writing tests for validation rules.

<code-snippet name="Pest Dataset Example" lang="php">
it('has emails', function (string $email) {
    expect($email)->not->toBeEmpty();
})->with([
    'james' => 'james@laravel.com',
    'taylor' => 'taylor@laravel.com',
]);
</code-snippet>

=== tailwindcss/core rules ===

## Tailwind CSS

- Use Tailwind CSS classes to style HTML; check and use existing Tailwind conventions within the project before writing your own.
- Offer to extract repeated patterns into components that match the project's conventions (i.e. Blade, JSX, Vue, etc.).
- Think through class placement, order, priority, and defaults. Remove redundant classes, add classes to parent or child carefully to limit repetition, and group elements logically.
- You can use the `search-docs` tool to get exact examples from the official documentation when needed.

### Spacing
- When listing items, use gap utilities for spacing; don't use margins.

<code-snippet name="Valid Flex Gap Spacing Example" lang="html">
    <div class="flex gap-8">
        <div>Superior</div>
        <div>Michigan</div>
        <div>Erie</div>
    </div>
</code-snippet>

### Dark Mode
- If existing pages and components support dark mode, new pages and components must support dark mode in a similar way, typically using `dark:`.

=== tailwindcss/v3 rules ===

## Tailwind CSS 3

- Always use Tailwind CSS v3; verify you're using only classes supported by this version.
</laravel-boost-guidelines>

=== 8. VERIFICACIÓN VISUAL OBLIGATORIA CON PLAYWRIGHT (UX/UI) ===

- Siempre que se modifique experiencia UX/UI (vistas Blade, CSS/Tailwind, JS de frontend, navegación, flujos visuales), la verificación debe incluir Playwright además de los tests automatizados. No se reporta un cambio de UI como listo solo con tests HTTP.
- Toolbox instalado FUERA del repositorio en `~/.local/mitai-playwright` (playwright-core + Chrome del sistema; no instalar dependencias de Playwright dentro del proyecto Laravel):
  - Captura: `node ~/.local/mitai-playwright/shot.js <url> <salida.png> [ancho] [alto] [scrollY] [fullpage]`
  - Aserciones de DOM/estado: scripts Node con `page.evaluate` (elementos visibles, clases, posición sticky, contadores).
- Mínimo a verificar en cada cambio de UI: desktop (1280px) y mobile (390px), comportamiento con scroll (sticky/fixed), y los flujos puntuales afectados. Revisar las capturas con `read` antes de reportar.
- Si el toolbox no existe, recrearlo (npm init + `npm install playwright-core`) antes de tocar UI; usar el Chrome del sistema (`executablePath: /usr/bin/google-chrome-stable`), sin descargar browsers.

## 8-bis. AMBIENTE DE FEATURE (COPIA DE PRODUCCIÓN + WORKTREE) — OBLIGATORIO

Regla del dueño (2026-12-13): **cada feature nueva se implementa en un ambiente aislado**, nunca directamente sobre la base `mitai` ni sobre el árbol del repositorio principal.

Ciclo completo por feature:
1. **Al empezar:** crear un worktree de Git nuevo para la feature (`git worktree add ../torneo-mitai-<feature> <rama>`).
2. Crear para ese worktree una **copia exacta de la base de datos de producción**: un `mysqldump` de producción restaurado en el MySQL de Docker con un nombre nuevo por feature (por ejemplo `mitai_feat_<feature>`). Usar las credenciales de `.env` del worktree (nunca commitearlas ni copiarlas a Engram).
3. Trabajar **toda la feature** en ese worktree contra esa base: código, tests (Pest sigue apuntando a `mitai_testing` salvo que la feature defina otra base fija) y verificación visual.
4. **Al terminar la feature:** borrar la base copiada y el worktree (`git worktree remove ../torneo-mitai-<feature>` + `docker compose exec app php artisan db:wipe --database=<feature>` o `DROP DATABASE`), sin dejar rastro.
5. Solo entonces, la rama de la feature se entrega para revisión/commit/merge según el flujo normal.

La base de desarrollo `mitai` del repositorio principal queda solo para el sitio "en vivo" local del dueño y para verificaciones puntuales que él pida; no se usa como banco de pruebas de features nuevas.

## 9. CONTEXTO COMPARTIDO DEL REDISEÑO

- Antes de continuar el rediseño, leer `.engram/CONTEXT.md` y contrastarlo con el estado actual de Git y la memoria de Engram.
- Todo el trabajo y los pushes del rediseño deben quedar en `feat/panel-admin-redesign`. No mergear a `main` sin autorización nueva y explícita.
- Actualizar el resumen compartido al cerrar cambios o decisiones, sin incluir credenciales, tokens, datos privados ni conversaciones completas.

### Verificación obligatoria de UX/UI

- Siempre que se modifique la experiencia de usuario o la interfaz (UX/UI), comprobar el flujo afectado en un navegador real mediante el MCP Playwright antes de dar el cambio por verificado.
- Usar un navegador con ventana visible y llevar la pestaña de prueba al frente para que el usuario pueda observar las acciones en tiempo real. No sustituirlo silenciosamente por ejecución sin ventana; si no se puede mostrar, informar el bloqueo.
- Comprobar las interacciones, los estados de error y la presentación en escritorio y móvil; registrar URL, tamaños de pantalla, escenarios y resultados observados.
- Antes de reproducir un recorte en escritorio, verificá y registrá la resolución real de la pantalla, la escala del sistema, el tamaño efectivo de la ventana y del viewport, y el zoom del navegador; reproducí con esa configuración además de los tamaños obligatorios. No confundas una pantalla emulada, `devicePixelRatio` ni `visualViewport.scale` con la resolución física o el porcentaje de zoom; si no podés comprobarlos, consultá al usuario.
- Lo que el usuario mira en vivo tiene que entrar completo en su ventana.
- Para la demostración en vivo, NO usar `browser_resize`. Si antes se usó, ejecutar `browser_close` y volver a navegar para que la página vuelva a seguir la ventana.
- Después comprobar con `browser_evaluate` que `innerWidth`×`innerHeight` no supera `outerWidth`×`outerHeight`, y que el pie de los diálogos (`.modal-footer`; en este proyecto los diálogos usan SweetAlert2 sin esa clase, así que se mide el pie real del diálogo) queda dentro de `innerHeight`.
- Los tamaños obligatorios de prueba (escritorio y móvil) se miden con `browser_resize` y `browser_evaluate`, sin pretender que el usuario los vea completos. Al terminar las medidas, ejecutar `browser_close` antes de mostrarle algo en vivo.
- Tamaños de pantalla obligatorios: en escritorio, *1920×1080 y 1280×720, que son los más utilizados; en móvil, **390×844*. En ambos tamaños de escritorio no debe haber desplazamiento horizontal ni textos de controles recortados. Indicar estos tamaños como criterio al delegar escritura o verificación de UX/UI.
- Las pruebas unitarias, los contratos de fuente y el DOM simulado complementan esta comprobación, pero no la reemplazan.
- Si el MCP Playwright no está disponible, registrar el bloqueo y dejar la verificación UX/UI pendiente; no declarar el cambio completamente verificado.

## 10. DISEÑO CON IDENTIDAD PROPIA (EVITAR AI-SLOP)

Fuente del concepto: https://www.operativaia.com/post/el-prompt-que-evita-que-tu-web-se-vea-como-todas-las-demas-hechas-con-ia/

- **Concepto:** sin una dirección explícita, la IA elige lo más esperable (la fuente más segura, la paleta más común y los componentes más previsibles) y el resultado se parece a cualquier otro sitio generado con IA. En Mitai, cada decisión visual debe justificarse en la identidad del torneo y no en el valor por defecto del modelo, del framework o de un kit.
- **Identidad vigente:** el diseño aprobado del rediseño tiene prioridad. Los colores salen de los tokens `--brand-navy` (dominante), `--brand-teal` (secundario) y `--brand-gold` (acento puntual), definidos en `resources/css/app.css` y expuestos en Tailwind como `brand-*`, `primary` y `secondary`. No se introducen colores, fuentes ni sombras fuera de esos tokens sin aprobación del usuario.
- **Evitar como opción por defecto:**
  - Fuentes genéricas como identidad: Inter, Roboto, Arial, Space Grotesk o la fuente del sistema. Una fuente declarada debe cargarse de verdad; si no carga, el sitio cae en la fuente del sistema operativo. Las impresiones y los emails pueden usar fuentes del sistema por compatibilidad.
  - Gradientes violeta o índigo sobre fondo blanco y los colores por defecto de kits, como el `indigo-*` heredado de Breeze.
  - La tarjeta centrada con sombra suave como solución para todo, los resplandores difusos decorativos (`blur-3xl`) y los emojis como decoración.
  - Paletas tímidas repartidas en partes iguales. Va mejor un color dominante con un acento marcado.
  - Textos de marketing genéricos. Los textos de la interfaz usan el vocabulario del torneo: planilla, fecha, edición, categoría, cancha.
- **Hacer:**
  - Comprometerse con una estética coherente basada en variables CSS.
  - Usar fondos con contexto (cancha, texturas del torneo) en lugar de gradientes al azar.
  - Si hay movimiento, concentrarlo en un único momento de alto impacto, solo con CSS y respetando `prefers-reduced-motion`.
- **Proceso:** antes de diseñar una pantalla o un componente visual nuevo, proponer 2 o 3 variantes de paleta y tipografía ancladas en esta identidad y esperar la aprobación del usuario antes de escribir el resto. Los ajustes puntuales del panel siguen los componentes `x-ui.*` existentes y no requieren variantes.
- **Formato de entrega:** todo diseño se entrega como un **único prototipo HTML navegable**: la pantalla principal con menú, enlaces y botones que abren cada pantalla adentro (ruteo por hash), con las interacciones funcionando y adaptable a escritorio y móvil. No se entregan tableros sueltos por pantalla; si hay varias direcciones, cada una es su propio prototipo navegable. Se muestra en una pestaña visible de la app.
- **Verificación:** al revisar una UI con Playwright (sección 9), comprobar también que no aparezcan los patrones de la lista anterior.
- **Deuda detectada (2026-10-24):**
  - Resuelto: la tipografía es Barlow, cargada en `head.blade.php` (`tests/Feature/TipografiaTest.php`).
  - Resuelto: no quedan clases `indigo-*` en las vistas Blade (`tests/Feature/PaletaMarcaTest.php`). Las pantallas de importar equipos de otra edición pasaron a los componentes `x-ui.*`.
  - Pendiente: hay resplandores `blur-3xl` decorativos en vistas públicas (`welcome`, `layouts/campeones`, `layouts/goleadores`, `layouts/vallas`, `layouts/fixture`).

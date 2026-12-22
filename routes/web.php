<?php

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\ControladorEquipoSeguido;
use App\Http\Controllers\ControladorEscudoChico;
use App\Http\Controllers\ControladorHome;
use App\Http\Controllers\ControladorNotificacionesEmail;
use App\Http\Controllers\ControladorPlanillaPublica;
use App\Http\Controllers\ControladorSeo;
use App\Http\Controllers\ControladorSuscripcion;
use App\Http\Controllers\ControladorWebhookResend;
use App\Http\Controllers\Google\LoginController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\Panel\ControladorCampeon;
use App\Http\Controllers\Panel\ControladorCategoria;
use App\Http\Controllers\Panel\ControladorCobros;
use App\Http\Controllers\Panel\ControladorConsultaJugador;
use App\Http\Controllers\Panel\ControladorCopa;
use App\Http\Controllers\Panel\ControladorEdicion;
use App\Http\Controllers\Panel\ControladorEnvioSuscriptores;
use App\Http\Controllers\Panel\ControladorEquipo;
use App\Http\Controllers\Panel\ControladorEquiposEdiciones;
use App\Http\Controllers\Panel\ControladorEquiposGrupos;
use App\Http\Controllers\Panel\ControladorEstadisticasJugadores;
use App\Http\Controllers\Panel\ControladorFase;
use App\Http\Controllers\Panel\ControladorFecha;
use App\Http\Controllers\Panel\ControladorGoleador;
use App\Http\Controllers\Panel\ControladorGrupos;
use App\Http\Controllers\Panel\ControladorImpresiones;
use App\Http\Controllers\Panel\ControladorInstanciaFinal;
use App\Http\Controllers\Panel\ControladorInstitucion;
use App\Http\Controllers\Panel\ControladorListaBuenaFe;
use App\Http\Controllers\Panel\ControladorPartidos;
use App\Http\Controllers\Panel\ControladorPlanillaJugador;
use App\Http\Controllers\Panel\ControladorPodio;
use App\Http\Controllers\Panel\ControladorPremios;
use App\Http\Controllers\Panel\ControladorReemplazoEquipo;
use App\Http\Controllers\Panel\ControladorSubcampeon;
use App\Http\Controllers\Panel\ControladorTablaGoleadores;
use App\Http\Controllers\Panel\ControladorTablaPosiciones;
use App\Http\Controllers\Panel\ControladorValla;
use App\Http\Controllers\Panel\ControladorVallasRanking;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\GuardarPaginaPublica;
use App\Http\Middleware\PanelEdicionContextMiddleware;
use App\Http\Middleware\UserAccesPanelMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/auth/redirect', [LoginController::class, 'redirect']);
Route::get('/auth/google/callback', [LoginController::class, 'callback']);

if (app()->environment('local')) {
    Route::get('Testloginfo', [LogController::class, 'Testloginfo'])->name('testloginfo');
}

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Sin sesión iniciada se atienden con la página guardada, sin conectarse a la base.
Route::middleware(GuardarPaginaPublica::class)->group(function () {
    Route::get('/', [ControladorHome::class, 'index'])->name('home');
    Route::get('/campeones', [ControladorHome::class, 'campeones'])->name('campeones');
    Route::get('/subcampeones', [ControladorHome::class, 'subcampeones'])->name('subcampeones');
    Route::get('/goleadores', [ControladorHome::class, 'goleadores'])->name('goleadores');
    Route::get('/vallas', [ControladorHome::class, 'vallas'])->name('vallas');
    Route::get('/fixture', [ControladorHome::class, 'fixture'])->name('fixture');
    Route::get('/tabla-de-posiciones', [ControladorHome::class, 'tablaPosiciones'])->name('tabla-posiciones');
    Route::get('/tabla-de-goleadores', [ControladorHome::class, 'tablaGoleadores'])->name('tabla-goleadores');
    Route::get('/tabla-de-vallas', [ControladorHome::class, 'tablaVallas'])->name('tabla-vallas');
    Route::get('/equipo-seguido', [ControladorEquipoSeguido::class, 'show'])->name('equipo-seguido');
    Route::get('/instancias-finales', [ControladorHome::class, 'instanciasFinales'])->name('instancias-finales');
});

Route::get('/planillas-publicas/{tipoPartido}/{publicToken}', [ControladorPlanillaPublica::class, 'show'])
    ->name('planillas-publicas.show');
// Sin sesión ni cookies: es una imagen, y una página puede pedir decenas.
Route::get('/fotos/equipos/chicos/{foto}.webp', [ControladorEscudoChico::class, 'show'])
    ->where('foto', '[A-Za-z0-9_-][A-Za-z0-9._-]*')
    ->withoutMiddleware('web')
    ->name('escudo-chico');
Route::get('/robots.txt', [ControladorSeo::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [ControladorSeo::class, 'sitemap'])->name('sitemap');
// Bajas y cambios de tópicos hechos desde Resend; sin CSRF (ver bootstrap/app.php), validado con la firma.
Route::post('/webhooks/resend', ControladorWebhookResend::class)->middleware('throttle:120,1')->name('webhooks.resend');

Route::get('/suscripcion', [ControladorSuscripcion::class, 'create'])->name('suscripcion.create');
Route::post('/suscripcion', [ControladorSuscripcion::class, 'store'])->middleware('throttle:suscripcion')->name('suscripcion.store');
Route::get('/suscripcion/{suscriptor}/confirmar', [ControladorSuscripcion::class, 'confirmar'])->middleware(['signed', 'throttle:10,1'])->name('suscripcion.confirmar');
Route::get('/suscripcion/{suscriptor}/preferencias', [ControladorSuscripcion::class, 'preferencias'])->middleware(['signed', 'throttle:10,1'])->name('suscripcion.preferencias');
Route::put('/suscripcion/{suscriptor}/preferencias', [ControladorSuscripcion::class, 'actualizarPreferencias'])->middleware(['signed', 'throttle:10,1'])->name('suscripcion.preferencias.update');
Route::get('/suscripcion/{suscriptor}/baja', [ControladorSuscripcion::class, 'confirmarBaja'])->middleware(['signed', 'throttle:10,1'])->name('suscripcion.baja.show');
Route::post('/suscripcion/{suscriptor}/baja', [ControladorSuscripcion::class, 'baja'])->middleware(['signed', 'throttle:10,1'])->name('suscripcion.baja');
Route::view('/terminos-y-condiciones', 'legales.terminos')->name('terminos');
Route::view('/politica-de-privacidad', 'legales.privacidad')->name('privacidad');
Route::get('forgot-password/{restablecer?}', [PasswordResetLinkController::class, 'create'])->name('password.request');

Route::group(['prefix' => 'Panel', 'middleware' => [UserAccesPanelMiddleware::class, 'auth', 'verified', PanelEdicionContextMiddleware::class]], function () {
    Route::get('cobros', [ControladorCobros::class, 'index'])->name('cobros.index');
    Route::get('cobros/imprimir', [ControladorCobros::class, 'imprimir'])->name('cobros.imprimir');
    Route::get('cobros/detalle', [ControladorCobros::class, 'detalle'])->name('cobros.detalle');
    Route::get('cobros/informe-deudores', [ControladorCobros::class, 'informeDeudores'])->name('cobros.informe-deudores');
    Route::get('cobros/informe-equipo', [ControladorCobros::class, 'informeEquipo'])->name('cobros.informe-equipo');
    Route::get('cobros/partido', [ControladorCobros::class, 'partido'])->name('cobros.partido');
    Route::get('cobros/deuda-manual', [ControladorCobros::class, 'deudaManual'])->name('cobros.deuda-manual');
    Route::post('cobros/deudas-manuales', [ControladorCobros::class, 'cargarDeudaManual'])->name('cobros.deudas-manuales');
    foreach (['pagos', 'exenciones', 'exenciones-edicion', 'politicas', 'no-vino', 'no-vino-deshacer', 'tarifa', 'activar'] as $operacion) {
        Route::post('cobros/'.$operacion, [ControladorCobros::class, 'operar'])->name('cobros.'.$operacion);
    }
    Route::post('cobros/pagos-editar', [ControladorCobros::class, 'editarPago'])->name('cobros.pagos-editar');
    Route::resource('equipo', ControladorEquipo::class);
    Route::resource('categoria', ControladorCategoria::class);
    Route::resource('edicion', ControladorEdicion::class);
    Route::resource('campeon', ControladorCampeon::class);
    Route::resource('subcampeon', ControladorSubcampeon::class);
    Route::get('podio', [ControladorPodio::class, 'index'])->name('podio.index');
    Route::post('podio/confirmar', [ControladorPodio::class, 'confirmar'])->name('podio.confirmar');
    Route::get('impresiones', [ControladorImpresiones::class, 'index'])->name('impresiones.index');
    Route::resource('copa', ControladorCopa::class);
    Route::resource('fecha', ControladorFecha::class);
    Route::resource('goleador', ControladorGoleador::class);
    Route::resource('valla', ControladorValla::class);
    Route::get('premios', [ControladorPremios::class, 'index'])->name('premios.index');
    Route::post('premios/goleador', [ControladorPremios::class, 'guardarGoleador'])->name('premios.goleador');
    Route::post('premios/valla', [ControladorPremios::class, 'guardarValla'])->name('premios.valla');
    Route::get('vallas', [ControladorVallasRanking::class, 'index'])->name('vallas.index');
    Route::resource('tabla_posicion', ControladorTablaPosiciones::class);
    Route::get('reemplazo-equipo/crear', [ControladorReemplazoEquipo::class, 'create'])->name('reemplazo-equipo.create');
    Route::get('reemplazo-equipo/buscar-otra-edicion', [ControladorReemplazoEquipo::class, 'buscarOtraEdicion'])->name('reemplazo-equipo.buscar-otra-edicion');
    Route::post('reemplazo-equipo', [ControladorReemplazoEquipo::class, 'store'])->name('reemplazo-equipo.store');
    Route::resource('grupos', ControladorGrupos::class);
    Route::resource('equipogrupo', ControladorEquiposGrupos::class);
    Route::post('equipogrupo/asignar-pendientes', [ControladorEquiposGrupos::class, 'asignarPendientes'])
        ->name('equipogrupo.asignar-pendientes');
    Route::resource('equipoedicion', ControladorEquiposEdiciones::class);
    Route::resource('partido', ControladorPartidos::class);
    Route::post('partido/{partido}/restablecer-resultado', [ControladorPartidos::class, 'restablecerResultado'])
        ->name('partido.restablecer-resultado');
    Route::post('partido/{partido}/reactivar-resultado-no-vino', [ControladorPartidos::class, 'reactivarResultadoNoVino'])
        ->name('partido.reactivar-resultado-no-vino');
    Route::get('partido-interzonal/create', [ControladorPartidos::class, 'createInterzonal'])->name('partido.create-interzonal');
    Route::post('partido-interzonal/store', [ControladorPartidos::class, 'storeInterzonal'])->name('partido.store-interzonal');
    Route::resource('tabla_goleador', ControladorTablaGoleadores::class);
    Route::resource('instancia_final', ControladorInstanciaFinal::class);
    Route::get('instancia_final/{instancia_final}/mover-a-fecha', [ControladorInstanciaFinal::class, 'moverAFecha'])
        ->whereNumber('instancia_final')->name('instancia_final.mover-fecha');
    Route::post('instancia_final/{instancia_final}/mover-a-fecha', [ControladorInstanciaFinal::class, 'guardarMoverAFecha'])
        ->whereNumber('instancia_final')->name('instancia_final.mover-fecha.store');
    Route::get('/instancia_final/{idEdicion}/{horario?}', [ControladorInstanciaFinal::class, 'index'])->name('instancia_final');
    Route::resource('fase', ControladorFase::class);
    Route::match(['get', 'post'], 'cargar-resultado', [ControladorPartidos::class, 'cargarResultado'])->name('cargar-resultado');
    Route::match(['get', 'post'], 'cargar-resultado-instancia', [ControladorInstanciaFinal::class, 'cargarResultadoInstancia'])->name('cargar-resultado-instancia');
    Route::get('seleccionar-categoria', [ControladorCampeon::class, 'seleccionarCategoria'])->name('seleccionar-categoria');
    Route::get('seleccionar-edicion', [ControladorEquiposEdiciones::class, 'seleccionarEdicion'])->name('seleccionar-edicion');
    // Búsqueda global de equipos por nombre (prioridad por idEdicion DESC)
    Route::get('buscar-equipos', [ControladorEquiposEdiciones::class, 'buscarEquipos'])->name('equipoedicion.buscar');
    Route::get('/admin', [ControladorHome::class, 'admin'])
        ->name('admin');
    Route::get('/admin/imprimir-tabla-posiciones', [ControladorHome::class, 'imprimirTablaPosiciones'])
        ->name('admin.imprimir-tabla-posiciones');
    Route::get('/admin/imprimir-fixture', [ControladorHome::class, 'imprimirFixture'])
        ->name('admin.imprimir-fixture');
    Route::get('/admin/imprimir-fixture-instancias-finales', [ControladorHome::class, 'imprimirFixtureInstanciasFinales'])
        ->name('admin.imprimir-fixture-instancias-finales');
    Route::get('/admin/imprimir-planilla-arbitros', [ControladorHome::class, 'imprimirPlanillaArbitros'])
        ->name('admin.imprimir-planilla-arbitros');
    Route::get('/admin/grupos-por-categoria/{idCategoria}', [ControladorHome::class, 'gruposPorCategoria'])
        ->name('admin.grupos-por-categoria');
    Route::get('/admin/fechas-por-categoria/{idCategoria}', [ControladorHome::class, 'fechasPorCategoria'])
        ->name('admin.fechas-por-categoria');
    Route::prefix('planilla')->group(function () {
        Route::get('/deudas/{partidoId}/{idEdicion}/{tipoPartido}', [ControladorPlanillaJugador::class, 'deudasPlanilla'])
            ->withoutMiddleware([UserAccesPanelMiddleware::class, 'auth', 'verified'])->name('planilla.deudas');
        Route::get('/{partidoId}/{idEdicion}/{tipoPartido}/{horario?}', [ControladorPlanillaJugador::class, 'mostrarPlanilla'])
            ->withoutMiddleware([UserAccesPanelMiddleware::class, 'auth', 'verified'])->name('planilla.show');
        Route::post('/agregar-jugador', [ControladorPlanillaJugador::class, 'agregarJugador'])->name('planilla.agregarJugador');
        Route::post('/actualizar-jugador', [ControladorPlanillaJugador::class, 'actualizarJugadores'])->name('planilla.actualizarJugadores');
        Route::post('/copiar-partido-anterior', [ControladorPlanillaJugador::class, 'copiarPlanillaPartidoAnterior'])->name('planilla.copiarPartidoAnterior');
        Route::post('/actualizar-goles-arbitros', [ControladorPlanillaJugador::class, 'actualizarGolesArbitros'])->name('planilla.actualizarGolesArbitros');
        Route::post('/aplicar-goles-arbitrales', [ControladorPlanillaJugador::class, 'aplicarGolesArbitrales'])->name('planilla.aplicarGolesArbitrales');
        Route::post('/confirmar-goles', [ControladorPlanillaJugador::class, 'confirmarGoles'])->name('planilla.confirmarGoles');
        Route::post('/quitar-confirmacion-goles', [ControladorPlanillaJugador::class, 'quitarConfirmacionGoles'])->name('planilla.quitarConfirmacionGoles');
        Route::post('/eliminar-jugador', [ControladorPlanillaJugador::class, 'eliminarJugador'])->name('planilla.eliminarJugador');
    });

    // Lista de Buena Fe
    Route::prefix('lista-buena-fe')->group(function () {
        Route::get('/conflictivos', [ControladorListaBuenaFe::class, 'conflictivos'])->name('lista-buena-fe.conflictivos');
        Route::get('/', [ControladorListaBuenaFe::class, 'index'])->name('lista-buena-fe.index');
        Route::get('/imprimir-planillas/{idEdicion}', [ControladorListaBuenaFe::class, 'imprimirPlanillas'])->name('lista-buena-fe.imprimir-planillas');
        Route::get('/imprimir-planillas-fecha/{idEdicion}/{idFecha}', [ControladorListaBuenaFe::class, 'imprimirPlanillasPorFecha'])
            ->whereNumber(['idEdicion', 'idFecha'])
            ->name('lista-buena-fe.imprimir-planillas-fecha');
        Route::get('/{idEquipo}/{idEdicion}', [ControladorListaBuenaFe::class, 'show'])->name('lista-buena-fe.show');
        Route::get('/pdf/{idEquipo}/{idEdicion}', [ControladorListaBuenaFe::class, 'pdf'])->name('lista-buena-fe.pdf');
        Route::get('/imprimir-planilla/{idEquipo}/{idEdicion}', [ControladorListaBuenaFe::class, 'imprimirPlanilla'])->name('lista-buena-fe.imprimir-planilla');
        Route::post('/agregar', [ControladorListaBuenaFe::class, 'agregarJugador'])->name('lista-buena-fe.agregar');
        Route::put('/dar-baja/{id}', [ControladorListaBuenaFe::class, 'darDeBaja'])->name('lista-buena-fe.dar-baja');
        Route::put('/reactivar/{id}', [ControladorListaBuenaFe::class, 'reactivar'])->name('lista-buena-fe.reactivar');
        Route::put('/actualizar/{id}', [ControladorListaBuenaFe::class, 'actualizar'])->name('lista-buena-fe.actualizar');
        Route::post('/migrar', [ControladorListaBuenaFe::class, 'migrarDesdePartidos'])->name('lista-buena-fe.migrar');
        Route::post('/migrar-todos', [ControladorListaBuenaFe::class, 'migrarTodos'])->name('lista-buena-fe.migrar-todos');
        Route::put('/resolver-conflicto/{id}', [ControladorListaBuenaFe::class, 'resolverConflicto'])->name('lista-buena-fe.resolver-conflicto');
        Route::get('/buscar-dni', [ControladorListaBuenaFe::class, 'buscarPorDni'])->name('lista-buena-fe.buscar-dni');
    });

    // En routes/web.php
    Route::get('/categorias-por-edicion/{id}', [ControladorEdicion::class, 'categoriasPorEdicion'])->name('categorias.por.edicion');
    Route::get('/equipos-por-categoria/{id}', [ControladorEdicion::class, 'equiposPorCategoria']);
    Route::get('/reporte-jugadores/{equipoId}/{idEdicion}/{partidoId}', [ControladorPlanillaJugador::class, 'generarReportePDF'])->name('reporte.jugadores');

    // Consulta de jugador
    Route::get('/consulta-jugador', [ControladorConsultaJugador::class, 'index'])->name('jugador.consulta');
    Route::post('/consulta-jugador/buscar', [ControladorConsultaJugador::class, 'buscar'])->name('jugador.buscar');
    Route::get('/consulta-jugador/rapida', [ControladorConsultaJugador::class, 'consultaRapida'])->name('jugador.consulta-rapida');

    // Gestión de Instituciones
    Route::prefix('instituciones')->group(function () {
        Route::get('/', [ControladorInstitucion::class, 'index'])->name('institucion.index');
        Route::post('/', [ControladorInstitucion::class, 'store'])->name('institucion.store');
        Route::put('/{institucion}', [ControladorInstitucion::class, 'update'])->name('institucion.update');
        Route::post('/cambiar-equipo', [ControladorInstitucion::class, 'cambiarInstitucionEquipo'])->name('institucion.cambiarEquipo');
        Route::post('/desvincular-equipo', [ControladorInstitucion::class, 'desvincularEquipo'])->name('institucion.desvincularEquipo');
    });

    // Estadísticas de Jugadores (vista global con estadísticas por edición)
    Route::get('/estadisticas-jugadores', [ControladorEstadisticasJugadores::class, 'index'])->name('estadisticas-jugadores');
});

// Gestión administrativa de notificaciones por email
Route::prefix('Panel/notificaciones')->middleware([UserAccesPanelMiddleware::class, 'auth'])->group(function () {
    Route::get('/', [ControladorNotificacionesEmail::class, 'listarUsuariosNotificaciones'])
        ->name('notificaciones.index');
    Route::post('/suscriptores/{id}/reenviar-verificacion', [ControladorNotificacionesEmail::class, 'reenviarVerificacionManual'])
        ->name('notificaciones.reenviar-verificacion');
    Route::get('/resumen-fecha/contar', [ControladorEnvioSuscriptores::class, 'contarResumenFecha'])
        ->name('notificaciones.resumen-fecha.contar');
    Route::post('/resumen-fecha/suscriptores', [ControladorEnvioSuscriptores::class, 'enviarResumenFecha'])
        ->name('notificaciones.resumen-fecha.suscriptores');
    Route::get('/resumen-dia/contar', [ControladorEnvioSuscriptores::class, 'contarResumenDia'])
        ->name('notificaciones.resumen-dia.contar');
    Route::post('/resumen-dia/suscriptores', [ControladorEnvioSuscriptores::class, 'enviarResumenDia'])
        ->name('notificaciones.resumen-dia.suscriptores');
    Route::get('/proxima-fecha/contar', [ControladorEnvioSuscriptores::class, 'contarProximaFecha'])
        ->name('notificaciones.proxima-fecha.contar');
    Route::post('/proxima-fecha/suscriptores', [ControladorEnvioSuscriptores::class, 'enviarProximaFecha'])
        ->name('notificaciones.proxima-fecha.suscriptores');
    Route::get('/avisos/contar', [ControladorEnvioSuscriptores::class, 'contarAvisoTorneo'])
        ->name('notificaciones.avisos.contar');
    Route::post('/avisos/suscriptores', [ControladorEnvioSuscriptores::class, 'enviarAvisoTorneo'])
        ->name('notificaciones.avisos.suscriptores');
});

// Rutas para gestión de suscripción a emails de notificación
// Toggle de suscripción (requiere autenticación)
Route::post('/email/toggle-suscripcion', [ControladorNotificacionesEmail::class, 'toggleEmailSubscription'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('email.toggle');

// Darse de baja de emails sin login (usando token de verificación via query string)
Route::get('/email/baja', [ControladorNotificacionesEmail::class, 'darseDeBajaEmail'])
    ->middleware('throttle:5,1')
    ->name('email.baja');

// One-click unsubscribe via POST (RFC 8058 - requerido por Gmail/Outlook)
Route::post('/email/baja', [ControladorNotificacionesEmail::class, 'oneClickUnsubscribe'])
    ->middleware('throttle:10,1')
    ->name('email.baja.post');

// Baja general para envíos masivos en BCC
Route::get('/email/baja-general', [ControladorNotificacionesEmail::class, 'formularioBajaGeneral'])
    ->middleware('throttle:20,1')
    ->name('email.baja-general.form');
Route::post('/email/baja-general', [ControladorNotificacionesEmail::class, 'procesarBajaGeneral'])
    ->middleware('throttle:20,1')
    ->name('email.baja-general.procesar');

// Estado de suscripción a emails (requiere autenticación)
Route::get('/email/estado', [ControladorNotificacionesEmail::class, 'estadoEmail'])
    ->middleware('auth')
    ->name('email.estado');

require __DIR__.'/auth.php';

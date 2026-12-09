<?php

use App\Http\Controllers\Admin\ActividadController as AdminActividadController;
use App\Http\Controllers\Admin\AnaliticaController as AdminAnaliticaController;
use App\Http\Controllers\Admin\AnuncioController as AdminAnuncioController;
use App\Http\Controllers\Admin\AsistenteController as AdminAsistenteController;
use App\Http\Controllers\Admin\BusquedaController as AdminBusquedaController;
use App\Http\Controllers\Admin\ConfiguracionController as AdminConfiguracionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\IntegracionController as AdminIntegracionController;
use App\Http\Controllers\Admin\OportunidadController as AdminOportunidadController;
use App\Http\Controllers\Admin\OrganizacionController as AdminOrganizacionController;
use App\Http\Controllers\Admin\ReporteController as AdminReporteController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\UsuarioController as AdminUsuarioController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarFileController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DirectorioOngController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Lab\SecurityLabController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\OportunidadController;
use App\Http\Controllers\Panel\OngPanelController;
use App\Http\Controllers\Panel\VoluntarioPanelController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PostulacionController;
use App\Http\Controllers\SoporteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Páginas Públicas
Route::get('/', [HomeController::class, 'index'])->name('index');

Route::get('/contacto', function () {
    return view('contacto');
})->name('contacto');

Route::get('/politica-privacidad', function () {
    return view('pages/privacidad');
})->name('privacidad');

Route::post('/contacto', function (Request $request) {
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255',
        'message' => 'required|string|max:5000',
    ]);

    // TODO: enviar por correo o almacenar el mensaje.
    return back()->with('success', '¡Mensaje enviado! Te responderemos muy pronto.');
})->name('contacto.enviar');

Route::get('/oportunidades', [OportunidadController::class, 'index'])->name('oportunidades');
Route::get('/detalle-oportunidad/{oportunidad:slug}', [OportunidadController::class, 'show'])->name('detalle-oportunidad');

// Directorio publico de ONG: mapa de Cusco y ficha de cada organizacion.
Route::get('/ongs', [DirectorioOngController::class, 'index'])->name('ongs.index');
Route::get('/ongs/{organizacion:slug}', [DirectorioOngController::class, 'show'])->name('ongs.show');

// Asistente virtual: disponible para visitantes y cuentas autenticadas.
// El rol, la conversación y los permisos se resuelven siempre en el servidor.
Route::prefix('asistente')->name('chatbot.')->middleware('throttle:chatbot')->group(function () {
    Route::post('/mensaje', [ChatbotController::class, 'mensaje'])->name('mensaje');
    Route::get('/historial', [ChatbotController::class, 'historial'])->name('historial');
    Route::post('/confirmar', [ChatbotController::class, 'confirmar'])->name('confirmar');
    Route::post('/reiniciar', [ChatbotController::class, 'reiniciar'])->name('reiniciar');
});

// Invitaciones .ics generadas por el canal de calendario. La URL es firmada
// y temporal: el archivo no se sirve públicamente.
Route::get('/integraciones/calendario/{archivo}', [CalendarFileController::class, 'show'])
    ->middleware('signed')
    ->name('integraciones.calendario');

// Bandeja interna de notificaciones.
Route::middleware('auth')->group(function () {
    Route::get('/notificaciones', [NotificacionController::class, 'index'])->name('notificaciones');
    Route::post('/notificaciones/leidas', [NotificacionController::class, 'marcarTodas'])->name('notificaciones.leidas');
});

// Rutas de Autenticación (Solo Invitados)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'index'])->name('login');
    Route::get('/registro-voluntario', [AuthController::class, 'registroVoluntario'])->name('registro-voluntario');
    Route::get('/registro-organizacion', [AuthController::class, 'registroOrganizacion'])->name('registro-organizacion');
    // Cada formulario envía a su propia ruta: el rol lo fija el controlador
    // según la ruta y nunca se confía en un campo del formulario.
    Route::post('/registro-voluntario', [AuthController::class, 'registrarVoluntario'])->name('registrar-voluntario');
    Route::post('/registro-organizacion', [AuthController::class, 'registrarOrganizacion'])->name('registrar-organizacion');
    Route::post('/logear', [AuthController::class, 'logear'])->middleware('throttle:login')->name('logear');
});

// Laboratorio de seguridad: solo local o testing, y apagado por defecto.
Route::middleware('auth')->prefix('lab/seguridad')->name('lab.')->group(function () {
    Route::get('/', [SecurityLabController::class, 'index'])->name('index');
    Route::get('/postulaciones/{postulacion}', [SecurityLabController::class, 'verPostulacion'])->name('postulacion');
    Route::get('/buscar', [SecurityLabController::class, 'buscar'])->name('buscar');
    Route::get('/comentarios', [SecurityLabController::class, 'comentarios'])->name('comentarios');
    Route::post('/comentarios', [SecurityLabController::class, 'guardarComentario'])->name('comentarios.store');
    Route::post('/perfil', [SecurityLabController::class, 'actualizarPerfil'])->name('perfil');
});

// Rutas Protegidas (Solo Usuarios Autenticados)
Route::middleware('auth')->group(function () {
    Route::get('/home', [AuthController::class, 'home'])->name('home');
    Route::get('/dashboard-organizacion', [OngPanelController::class, 'resumen'])->middleware('role:organizacion')->name('dashboard-organizacion');
    Route::get('/dashboard-admin', [AdminDashboardController::class, 'index'])->middleware('role:admin')->name('dashboard-admin');
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/postular', [PostulacionController::class, 'guardar'])->middleware('role:voluntario')->name('postular');
    Route::post('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::post('/perfil/skills', [PerfilController::class, 'skills'])->name('perfil.skills');
    Route::post('/soporte', [SoporteController::class, 'store'])->name('soporte.store');
});

// Espacio del estudiante: una pagina y una URL por seccion.
Route::middleware(['auth', 'role:voluntario'])->prefix('mi-espacio')->name('voluntario.')->group(function () {
    Route::get('/', [VoluntarioPanelController::class, 'resumen'])->name('resumen');
    Route::get('/skills', [VoluntarioPanelController::class, 'skills'])->name('skills');
    Route::get('/matches', [VoluntarioPanelController::class, 'matches'])->name('matches');
    Route::get('/postulaciones', [VoluntarioPanelController::class, 'postulaciones'])->name('postulaciones');
    Route::get('/impacto', [VoluntarioPanelController::class, 'impacto'])->name('impacto');
    Route::get('/mensajes', [VoluntarioPanelController::class, 'mensajes'])->name('mensajes');
    Route::post('/postular/{oportunidad}', [VoluntarioPanelController::class, 'postular'])->name('postular');
});

// Panel de la ONG: paginas propias y acciones persistentes sobre candidatos.
Route::middleware(['auth', 'role:organizacion'])->prefix('panel-ong')->name('ong.')->group(function () {
    Route::get('/', [OngPanelController::class, 'resumen'])->name('resumen');
    Route::get('/oportunidades', [OngPanelController::class, 'oportunidades'])->name('oportunidades');
    Route::post('/oportunidades', [OngPanelController::class, 'guardarOportunidad'])->name('oportunidades.store');
    Route::get('/talento', [OngPanelController::class, 'talento'])->name('talento');
    Route::get('/candidatos', [OngPanelController::class, 'candidatos'])->name('candidatos');
    Route::patch('/candidatos/{postulacion}', [OngPanelController::class, 'actualizarCandidato'])->name('candidatos.actualizar');
    Route::get('/metricas', [OngPanelController::class, 'metricas'])->name('metricas');
    Route::get('/mensajes', [OngPanelController::class, 'mensajes'])->name('mensajes');
    Route::get('/mi-ong', [OngPanelController::class, 'perfil'])->name('perfil');
    Route::patch('/mi-ong', [OngPanelController::class, 'actualizarPerfil'])->name('perfil.update');
});

// Panel de administracion: cada modulo tiene su propia ruta y accion.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard-admin'))->name('home');
    Route::get('/buscar', [AdminBusquedaController::class, 'index'])->name('buscar');

    // Usuarios y moderacion de cuentas.
    Route::get('/usuarios', [AdminUsuarioController::class, 'index'])->name('usuarios.index');
    Route::get('/usuarios/exportar', [AdminUsuarioController::class, 'exportar'])->name('usuarios.exportar');
    Route::get('/usuarios/{user}', [AdminUsuarioController::class, 'show'])->name('usuarios.show');
    Route::patch('/usuarios/{user}/bloquear', [AdminUsuarioController::class, 'bloquear'])->name('usuarios.bloquear');
    Route::patch('/usuarios/{user}/reactivar', [AdminUsuarioController::class, 'reactivar'])->name('usuarios.reactivar');
    Route::patch('/usuarios/{user}/rol', [AdminUsuarioController::class, 'cambiarRol'])->name('usuarios.rol');
    Route::patch('/usuarios/{user}/notas', [AdminUsuarioController::class, 'notas'])->name('usuarios.notas');
    Route::post('/usuarios/{user}/reportes', [AdminReporteController::class, 'store'])->name('reportes.store');

    // Verificacion de ONG.
    Route::get('/organizaciones', [AdminOrganizacionController::class, 'index'])->name('organizaciones.index');
    Route::get('/organizaciones/exportar', [AdminOrganizacionController::class, 'exportar'])->name('organizaciones.exportar');
    Route::patch('/organizaciones/{organizacion:id}/revisar', [AdminOrganizacionController::class, 'revisar'])->name('organizaciones.revisar');

    // Curaduria de oportunidades.
    Route::get('/oportunidades', [AdminOportunidadController::class, 'index'])->name('oportunidades.index');
    Route::get('/oportunidades/exportar', [AdminOportunidadController::class, 'exportar'])->name('oportunidades.exportar');
    Route::patch('/oportunidades/{oportunidad}/estado', [AdminOportunidadController::class, 'cambiarEstado'])->name('oportunidades.estado');
    Route::patch('/oportunidades/{oportunidad}/destacar', [AdminOportunidadController::class, 'destacar'])->name('oportunidades.destacar');
    Route::delete('/oportunidades/{oportunidad}', [AdminOportunidadController::class, 'destroy'])->name('oportunidades.destroy');

    // Reportes de moderacion.
    Route::get('/reportes', [AdminReporteController::class, 'index'])->name('reportes.index');
    Route::patch('/reportes/{reporte}/resolver', [AdminReporteController::class, 'resolver'])->name('reportes.resolver');
    Route::patch('/reportes/{reporte}/descartar', [AdminReporteController::class, 'descartar'])->name('reportes.descartar');

    // Soporte.
    Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [AdminTicketController::class, 'store'])->name('tickets.store');
    Route::patch('/tickets/{ticket}/responder', [AdminTicketController::class, 'responder'])->name('tickets.responder');
    Route::patch('/tickets/{ticket}/cerrar', [AdminTicketController::class, 'cerrar'])->name('tickets.cerrar');

    // Anuncios internos.
    Route::get('/anuncios', [AdminAnuncioController::class, 'index'])->name('anuncios.index');
    Route::post('/anuncios', [AdminAnuncioController::class, 'store'])->name('anuncios.store');
    Route::patch('/anuncios/{anuncio}/toggle', [AdminAnuncioController::class, 'toggle'])->name('anuncios.toggle');
    Route::delete('/anuncios/{anuncio}', [AdminAnuncioController::class, 'destroy'])->name('anuncios.destroy');

    // Analiticas, configuracion y auditoria.
    Route::get('/analiticas', [AdminAnaliticaController::class, 'index'])->name('analiticas');
    Route::get('/asistente', [AdminAsistenteController::class, 'index'])->name('asistente');

    // Integraciones reales y clientes de la API/MCP.
    Route::get('/integraciones', [AdminIntegracionController::class, 'index'])->name('integraciones');
    Route::post('/integraciones/clientes', [AdminIntegracionController::class, 'storeClient'])->name('integraciones.clientes.store');
    Route::patch('/integraciones/clientes/{client}/revocar', [AdminIntegracionController::class, 'revokeClient'])->name('integraciones.clientes.revoke');
    Route::patch('/integraciones/contactos/{contact}', [AdminIntegracionController::class, 'updateContact'])->name('integraciones.contactos.update');
    Route::post('/integraciones/probar', [AdminIntegracionController::class, 'test'])->name('integraciones.test');

    Route::get('/configuracion', [AdminConfiguracionController::class, 'index'])->name('configuracion');
    Route::patch('/configuracion', [AdminConfiguracionController::class, 'update'])->name('configuracion.update');
    Route::get('/actividad', [AdminActividadController::class, 'index'])->name('actividad');
});

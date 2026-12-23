<?php

use App\Http\Controllers\ControladorAcademicoCurso;
use App\Http\Controllers\ControladorActaCurso;
use App\Http\Controllers\ControladorConfiguracionCertificado;
use App\Http\Controllers\ControladorCurso;
use App\Http\Controllers\ControladorDni;
use App\Http\Controllers\ControladorEscaneoAsistencia;
use App\Http\Controllers\ControladorHorarioCurso;
use App\Http\Controllers\ControladorInicio;
use App\Http\Controllers\ControladorInscripcion;
use App\Http\Controllers\ControladorKioscoAsistencia;
use App\Http\Controllers\ControladorMaterialCurso;
use App\Http\Controllers\ControladorNotificacionCurso;
use App\Http\Controllers\ControladorPanel;
use App\Http\Controllers\ControladorRegistroPendiente;
use App\Http\Controllers\ControladorReporteCurso;
use App\Http\Controllers\ControladorSgd;
use App\Http\Controllers\ControladorSolicitudRol;
use App\Http\Controllers\ControladorUsuario;
use App\Http\Controllers\ControladorVerificacionCertificado;
use App\Http\Controllers\ControladorVerificacionCorreo;
use App\Http\Middleware\NormalizarCredencialesAuth;
use Illuminate\Support\Facades\Route;

Route::get('/', ControladorInicio::class)->name('inicio');

// Catálogo y consulta de capacitaciones (rutas públicas e internas en español)
Route::get('cursos', [ControladorCurso::class, 'indice'])->name('cursos.indice');
Route::get('cursos/crear', [ControladorCurso::class, 'crear'])->name('cursos.crear')->middleware(['auth', 'verified']);
Route::post('cursos', [ControladorCurso::class, 'guardar'])->name('cursos.guardar')->middleware(['auth', 'verified']);
Route::get('cursos/{curso}', [ControladorCurso::class, 'mostrar'])->name('cursos.mostrar');
Route::get('cursos/{curso}/editar', [ControladorCurso::class, 'editar'])->name('cursos.editar')->middleware(['auth', 'verified']);
Route::put('cursos/{curso}', [ControladorCurso::class, 'actualizar'])->name('cursos.actualizar')->middleware(['auth', 'verified']);
Route::delete('cursos/{curso}', [ControladorCurso::class, 'eliminar'])->name('cursos.eliminar')->middleware(['auth', 'verified']);

Route::post('cursos/{curso}/inscribir', [ControladorInscripcion::class, 'guardar'])
    ->middleware('throttle:inscripcion-publica')
    ->name('cursos.inscribir');

// Horarios públicos
Route::get('horarios', [ControladorHorarioCurso::class, 'indice'])->name('horarios.indice');
Route::get('api/horarios', [ControladorHorarioCurso::class, 'api'])->name('api.horarios')->middleware('throttle:60,1');

// Portal público de validación de certificados
Route::get('certificados', [ControladorVerificacionCertificado::class, 'portal'])->name('certificados.indice');
Route::get('certificados/verificar/{codigo}', [ControladorVerificacionCertificado::class, 'redireccionVerificar'])
    ->name('certificados.verificar');

Route::get('api/dni/{dni}', [ControladorDni::class, 'consultar'])
    ->name('dni.consultar')
    ->middleware('throttle:consulta-dni');

Route::get('api/sgd/servidores/{dni}', [ControladorSgd::class, 'legajoServidor'])
    ->name('api.sgd.servidores')
    ->middleware('throttle:60,1');

Route::get('api/certificados/consultar', [ControladorVerificacionCertificado::class, 'consultar'])
    ->name('certificados.consultar')
    ->middleware('throttle:60,1');

Route::post('api/certificados/verificar-integridad', [ControladorVerificacionCertificado::class, 'verificarIntegridad'])
    ->name('certificados.verificar_integridad')
    ->middleware('throttle:60,1');

// Registro en dos pasos: no se inserta en users hasta validar el código de 6 dígitos enviado al correo.
Route::middleware(['guest', NormalizarCredencialesAuth::class])->group(function (): void {
    Route::post('register', [ControladorRegistroPendiente::class, 'registrar'])
        ->middleware('throttle:10,1')
        ->name('register.store');
    Route::get('registro/verificar', [ControladorRegistroPendiente::class, 'mostrarVerificacion'])
        ->name('registro.verificar');
    Route::post('registro/verificar', [ControladorRegistroPendiente::class, 'verificar'])
        ->middleware('throttle:6,1')
        ->name('registro.verificar.store');
    Route::post('registro/verificar/reenviar', [ControladorRegistroPendiente::class, 'reenviar'])
        ->middleware('throttle:6,1')
        ->name('registro.verificar.reenviar');
    Route::post('registro/verificar/cancelar', [ControladorRegistroPendiente::class, 'cancelar'])
        ->name('registro.verificar.cancelar');
});

Route::post('email/verificar-codigo', [ControladorVerificacionCorreo::class, 'verificarCodigo'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.code');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('panel', ControladorPanel::class)->name('panel');
    Route::get('dashboard', fn () => redirect()->route('panel'))->name('dashboard');

    Route::put('inscripciones/{inscripcion}', [ControladorInscripcion::class, 'actualizar'])->name('inscripciones.actualizar');
    Route::get('inscripciones/{inscripcion}/qr-credencial', [ControladorInscripcion::class, 'qrCredencial'])->name('inscripciones.qr-credencial');
    Route::get('cursos/{curso}/qr', [ControladorCurso::class, 'qrCurso'])->name('cursos.qr');
    Route::delete('inscripciones/{inscripcion}', [ControladorInscripcion::class, 'eliminar'])->name('inscripciones.eliminar');
    Route::post('inscripciones/{inscripcion}/asistencia', [ControladorInscripcion::class, 'registrarAsistencia'])->name('inscripciones.asistencia');
    Route::post('inscripciones/{inscripcion}/certificado', [ControladorInscripcion::class, 'generarCertificado'])->name('inscripciones.certificado');

    // Módulo Académico: Asistencia por Sesión, QR Firmado y Permanencia
    Route::post('cursos/{curso}/sesiones/{sesion}/asistencia', [ControladorAcademicoCurso::class, 'registrarAsistenciaSesion'])->whereNumber('sesion')->name('cursos.sesiones.asistencia');
    Route::get('cursos/{curso}/sesiones/{sesion}/qr', [ControladorAcademicoCurso::class, 'qrSesion'])->whereNumber('sesion')->name('cursos.sesiones.qr');
    Route::post('cursos/{curso}/asistencia/sincronizar', [ControladorAcademicoCurso::class, 'sincronizarAsistenciaOffline'])->name('cursos.asistencia.sincronizar');
    Route::post('cursos/{curso}/asistencia/por-credencial', [ControladorAcademicoCurso::class, 'registrarPorCredencial'])->name('cursos.asistencia.por-credencial');
    Route::post('cursos/{curso}/asistencia/permanencia', [ControladorAcademicoCurso::class, 'registrarPermanenciaAuditorio'])->name('cursos.asistencia.permanencia');

    // Kiosco con Lector de DNI y Padrón en Vivo (Online + Offline)
    Route::get('cursos/{curso}/kiosco/{sesion}', [ControladorKioscoAsistencia::class, 'mostrar'])->whereNumber('sesion')->name('cursos.sesiones.kiosco');
    Route::post('cursos/{curso}/sesiones/{sesion}/marcas', [ControladorKioscoAsistencia::class, 'guardarMarca'])->whereNumber('sesion')->name('cursos.sesiones.marcas');
    Route::post('cursos/{curso}/sesiones/{sesion}/marcas/sincronizar', [ControladorKioscoAsistencia::class, 'sincronizarMarcas'])->whereNumber('sesion')->name('cursos.sesiones.marcas.sincronizar');
    Route::get('cursos/{curso}/sesiones/{sesion}/padron', [ControladorKioscoAsistencia::class, 'padron'])->whereNumber('sesion')->name('cursos.sesiones.padron');
    Route::post('cursos/{curso}/sesiones/{sesion}/cerrar', [ControladorKioscoAsistencia::class, 'cerrar'])->whereNumber('sesion')->name('cursos.sesiones.cerrar');
    Route::post('cursos/{curso}/sesiones/{sesion}/justificar/{inscripcion}', [ControladorKioscoAsistencia::class, 'justificar'])->whereNumber('sesion')->name('cursos.sesiones.justificar');

    Route::get('asistencia/escanear/{curso}/{sesion}', [ControladorEscaneoAsistencia::class, 'mostrar'])
        ->whereNumber('sesion')
        ->middleware('signed')
        ->name('asistencia.escanear');
    Route::post('asistencia/escanear/{curso}/{sesion}', [ControladorEscaneoAsistencia::class, 'guardar'])
        ->whereNumber('sesion')
        ->middleware('signed')
        ->name('asistencia.escanear.guardar');

    // Actas, Certificados, Materiales, Avisos y Reportes
    Route::post('cursos/{curso}/acta/cerrar', [ControladorActaCurso::class, 'cerrar'])->name('cursos.acta.cerrar');
    Route::post('cursos/{curso}/acta/reabrir', [ControladorActaCurso::class, 'reabrir'])->name('cursos.acta.reabrir');
    Route::post('cursos/{curso}/certificados/emitir-lote', [ControladorActaCurso::class, 'emitirEnLote'])->name('cursos.certificados.emitir-lote');
    Route::post('cursos/{curso}/configuracion-certificado', [ControladorConfiguracionCertificado::class, 'actualizar'])->name('cursos.configuracion-certificado.actualizar');
    Route::post('cursos/{curso}/configuracion-certificado/restablecer', [ControladorConfiguracionCertificado::class, 'restablecer'])->name('cursos.configuracion-certificado.restablecer');
    Route::get('cursos/{curso}/certificados/{inscripcion}/datos', [ControladorConfiguracionCertificado::class, 'datosInscripcion'])->name('cursos.certificados.datos');
    Route::get('cursos/{curso}/reportes/asistencia-csv', [ControladorReporteCurso::class, 'exportarAsistenciaCsv'])->name('cursos.reportes.asistencia-csv');
    Route::get('cursos/{curso}/reportes/acta-csv', [ControladorReporteCurso::class, 'exportarActaCsv'])->name('cursos.reportes.acta-csv');
    Route::get('cursos/{curso}/reportes/acta', [ControladorReporteCurso::class, 'reporteActa'])->name('cursos.reportes.acta');
    Route::post('cursos/{curso}/materiales', [ControladorMaterialCurso::class, 'guardar'])->name('cursos.materiales.guardar');
    Route::delete('cursos/{curso}/materiales/{material}', [ControladorMaterialCurso::class, 'eliminar'])->name('cursos.materiales.eliminar');
    Route::post('cursos/{curso}/notificaciones', [ControladorNotificacionCurso::class, 'guardar'])->name('cursos.notificaciones.guardar');
    Route::delete('cursos/{curso}/notificaciones/{aviso}', [ControladorNotificacionCurso::class, 'eliminar'])->name('cursos.notificaciones.eliminar');
    Route::post('notificaciones/leer-todas', [ControladorNotificacionCurso::class, 'marcarTodasComoLeidas'])->name('notificaciones.leer-todas');
    Route::post('notificaciones/{notificacion}/leer', [ControladorNotificacionCurso::class, 'marcarComoLeida'])->name('notificaciones.leer');

    // Solicitudes de ascenso de rol (participante/docente -> superadmin)
    Route::post('solicitudes-rol', [ControladorSolicitudRol::class, 'guardar'])
        ->middleware('throttle:5,1')
        ->name('solicitudes-rol.guardar');
    Route::post('solicitudes-rol/{solicitudRol}/aprobar', [ControladorSolicitudRol::class, 'aprobar'])
        ->name('solicitudes-rol.aprobar');
    Route::post('solicitudes-rol/{solicitudRol}/rechazar', [ControladorSolicitudRol::class, 'rechazar'])
        ->name('solicitudes-rol.rechazar');

    // Administración de Usuarios y Roles (Solo Administrador / Super Administrador)
    Route::get('usuarios', [ControladorUsuario::class, 'indice'])->name('usuarios.indice');
    Route::put('usuarios/{usuario}/rol', [ControladorUsuario::class, 'actualizarRol'])->name('usuarios.actualizar-rol');
});

require __DIR__.'/settings.php';

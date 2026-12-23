<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use App\Http\Requests\ActualizarRolUsuarioRequest;
use App\Models\SolicitudRol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ControladorUsuario extends Controller
{
    /**
     * Directorio y administración institucional de usuarios, solicitudes de rol y matriz RBAC.
     */
    public function indice(Request $solicitud): Response
    {
        Gate::authorize('verListado', Usuario::class);

        /** @var Usuario $actor */
        $actor = $solicitud->user();
        $busqueda = trim((string) $solicitud->input('busqueda', $solicitud->input('search', '')));
        $rolSeleccionado = (string) $solicitud->input('rol', $solicitud->input('role', 'todos'));

        $consultaUsuarios = Usuario::query()
            ->withCount(['inscripciones', 'cursosDictados']);

        if ($busqueda !== '') {
            $consultaUsuarios->where(function ($consulta) use ($busqueda): void {
                $consulta->where('name', 'like', "%{$busqueda}%")
                    ->orWhere('paterno', 'like', "%{$busqueda}%")
                    ->orWhere('materno', 'like', "%{$busqueda}%")
                    ->orWhere('email', 'like', "%{$busqueda}%")
                    ->orWhere('dni', 'like', "%{$busqueda}%");
            });
        }

        if ($rolSeleccionado !== 'todos' && $rolSeleccionado !== 'all' && in_array($rolSeleccionado, ['superadmin', 'admin', 'docente', 'participante'], true)) {
            $consultaUsuarios->where('rol', $rolSeleccionado);
        }

        $usuarios = $consultaUsuarios->latest('id')
            ->paginate(15)
            ->withQueryString();

        $conteosPorRol = Usuario::query()
            ->toBase()
            ->selectRaw('rol, count(*) as total')
            ->groupBy('rol')
            ->pluck('total', 'rol');

        $estadisticas = [
            'total' => (int) $conteosPorRol->sum(),
            'administradores' => (int) ($conteosPorRol[RolUsuario::SuperAdmin->value] ?? 0) + (int) ($conteosPorRol[RolUsuario::Admin->value] ?? 0),
            'docentes' => (int) ($conteosPorRol[RolUsuario::Docente->value] ?? 0),
            'participantes' => (int) ($conteosPorRol[RolUsuario::Participante->value] ?? 0),
        ];

        $solicitudesRol = [];
        $solicitudesPendientes = 0;

        if ($actor->esSuperAdmin()) {
            $solicitudesPendientes = SolicitudRol::query()
                ->where('estado', SolicitudRol::ESTADO_PENDIENTE)
                ->count();

            $solicitudesRol = SolicitudRol::query()
                ->with(['usuario:id,name,paterno,materno,email,dni,rol', 'revisor:id,name,paterno,materno'])
                ->orderByRaw("CASE WHEN estado = 'pendiente' THEN 0 ELSE 1 END")
                ->latest('id')
                ->take(50)
                ->get()
                ->map(static function (SolicitudRol $item): array {
                    return [
                        'id' => $item->id,
                        'usuario_id' => $item->usuario_id,
                        'solicitante_nombre' => $item->usuario->nombre_completo,
                        'solicitante_correo' => $item->usuario->email,
                        'solicitante_dni' => $item->usuario->dni,
                        'rol_actual' => $item->rol_actual,
                        'rol_solicitado' => $item->rol_solicitado,
                        'motivo' => $item->motivo,
                        'referencia' => $item->referencia,
                        'estado' => $item->estado,
                        'observacion_revision' => $item->observacion_revision,
                        'revisor_nombre' => $item->revisor?->nombre_completo,
                        'revisado_en' => $item->revisado_en?->toISOString(),
                        'created_at' => $item->created_at?->toISOString(),
                    ];
                })
                ->all();
        }

        $matrizPermisos = [
            [
                'modulo' => 'Capacitaciones y Cursos',
                'descripcion' => 'Creación, edición de contenidos, horarios y aforos de capacitaciones.',
                'admin' => 'Acceso Total (Crear, editar y eliminar cualquier curso)',
                'docente' => 'Gestionar los cursos asignados como instructor',
                'participante' => 'Ver catálogo público y cronograma de horarios',
            ],
            [
                'modulo' => 'Inscripción y Padrón',
                'descripcion' => 'Inscripción de postulantes con DNI, control de vacantes y padrón oficial.',
                'admin' => 'Inscribir, editar datos, retirar y gestionar participantes',
                'docente' => 'Visualizar y gestionar el padrón de inscritos en sus cursos',
                'participante' => 'Inscribirse directamente con DNI en cursos abiertos',
            ],
            [
                'modulo' => 'Control de Asistencia (QR y Kiosco)',
                'descripcion' => 'Proyección de QR dinámico, kiosco con lector DNI y cola offline.',
                'admin' => 'Supervisar y registrar asistencias en cualquier capacitación',
                'docente' => 'Proyectar QR dinámico y operar kiosco en sus sesiones',
                'participante' => 'Escanear QR de clase y presentar credencial QR',
            ],
            [
                'modulo' => 'Cierre de Actas y Notas',
                'descripcion' => 'Registro de notas vigesimales (0-20) y cierre inmutable de acta oficial.',
                'admin' => 'Auditar, reabrir y cerrar actas oficiales',
                'docente' => 'Ingresar notas finales y cerrar el acta oficial de su curso',
                'participante' => 'Visualizar su porcentaje de asistencia y nota obtenida',
            ],
            [
                'modulo' => 'Certificación Criptográfica',
                'descripcion' => 'Personalización y emisión de diplomas con sello HMAC-SHA-256.',
                'admin' => 'Emisión individual y en lote a aprobados de cualquier curso',
                'docente' => 'Emitir certificados a participantes aprobados de su curso',
                'participante' => 'Descargar su certificado PDF y consultar validez por DNI',
            ],
            [
                'modulo' => 'Seguridad, Roles y Solicitudes',
                'descripcion' => 'Aprobación de solicitudes de permisos, control de cuentas y auditoría.',
                'admin' => 'Super Admin: aprobación total. Admin: gestión de docentes y participantes.',
                'docente' => 'Puede solicitar ascenso a Administrador',
                'participante' => 'Puede solicitar ascenso a Docente o Administrador',
            ],
        ];

        $roles = [
            ['valor' => 'admin', 'etiqueta' => 'Administrador', 'descripcion' => 'Control sobre cursos, actas, certificados y roles operativos.'],
            ['valor' => 'docente', 'etiqueta' => 'Docente / Instructor', 'descripcion' => 'Dicta cursos asignados, proyecta QR, registra asistencia, avisos y notas.'],
            ['valor' => 'participante', 'etiqueta' => 'Participante / Alumno', 'descripcion' => 'Se inscribe, asiste por QR, recibe avisos y descarga certificados.'],
        ];

        if ($actor->esSuperAdmin()) {
            array_unshift($roles, [
                'valor' => 'superadmin',
                'etiqueta' => 'Super Administrador',
                'descripcion' => 'Propietario del sistema con control total y aprobación de solicitudes.',
            ]);
        }

        $tabInicial = $actor->esSuperAdmin() && $solicitud->query('tab') === 'solicitudes'
            ? 'solicitudes'
            : ($solicitud->query('tab') === 'matriz' ? 'matriz' : 'directorio');

        return Inertia::render('usuarios/Indice', [
            'usuarios' => $usuarios,
            'filtros' => [
                'busqueda' => $busqueda,
                'rol' => $rolSeleccionado,
            ],
            'estadisticas' => $estadisticas,
            'matriz_permisos' => $matrizPermisos,
            'roles' => $roles,
            'es_superadmin' => $actor->esSuperAdmin(),
            'solicitudes_rol' => $solicitudesRol,
            'solicitudes_pendientes' => $solicitudesPendientes,
            'tab_inicial' => $tabInicial,
        ]);
    }

    /**
     * Actualiza el rol institucional de un usuario protegiendo al último administrador / super administrador.
     */
    public function actualizarRol(ActualizarRolUsuarioRequest $solicitud, Usuario $usuario): RedirectResponse
    {
        /** @var Usuario $usuarioActual */
        $usuarioActual = $solicitud->user();
        $datosValidados = $solicitud->validated();
        $nuevoRol = (string) $datosValidados['rol'];
        $rolEnum = RolUsuario::from($nuevoRol);

        $resultado = DB::transaction(function () use ($usuario, $usuarioActual, $rolEnum): string {
            $usuarioBloqueado = Usuario::query()
                ->whereKey($usuario->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($usuarioBloqueado->esSuperAdmin() && ! $usuarioActual->esSuperAdmin()) {
                return 'protegido_superadmin';
            }

            if ($usuarioBloqueado->esSuperAdmin() && $rolEnum !== RolUsuario::SuperAdmin) {
                $cantidadSuperAdmins = Usuario::query()
                    ->where('rol', RolUsuario::SuperAdmin->value)
                    ->lockForUpdate()
                    ->count();

                if ($cantidadSuperAdmins <= 1) {
                    return 'ultimo_superadmin';
                }
            }

            if ($usuarioBloqueado->id === $usuarioActual->id && ! in_array($rolEnum, [RolUsuario::SuperAdmin, RolUsuario::Admin], true)) {
                $cantidadAdministradores = Usuario::query()
                    ->whereIn('rol', [RolUsuario::SuperAdmin->value, RolUsuario::Admin->value])
                    ->lockForUpdate()
                    ->count();

                if ($cantidadAdministradores <= 1) {
                    return 'ultimo_admin';
                }
            }

            $usuarioBloqueado->rol = $rolEnum;
            $usuarioBloqueado->save();

            return 'ok';
        });

        if ($resultado === 'protegido_superadmin') {
            return back()->with('error', 'Operación denegada: solo el Super Administrador puede gestionar esa cuenta.');
        }

        if ($resultado === 'ultimo_superadmin') {
            return back()->with('error', 'Operación denegada: debe existir al menos un Super Administrador activo en el sistema.');
        }

        if ($resultado === 'ultimo_admin') {
            return back()->with('error', 'Operación denegada: eres el único administrador del sistema. Asigna primero otro administrador.');
        }

        $etiquetaRol = $rolEnum->etiqueta();

        return back()->with('success', "El rol de {$usuario->name} fue actualizado exitosamente a '{$etiquetaRol}'.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use App\Http\Requests\ActualizarRolUsuarioRequest;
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
     * Directorio y administración institucional de usuarios, roles y matriz RBAC.
     */
    public function indice(Request $solicitud): Response
    {
        Gate::authorize('verListado', Usuario::class);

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

        if ($rolSeleccionado !== 'todos' && $rolSeleccionado !== 'all' && in_array($rolSeleccionado, ['admin', 'docente', 'participante'], true)) {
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
            'administradores' => (int) ($conteosPorRol[RolUsuario::Admin->value] ?? 0),
            'docentes' => (int) ($conteosPorRol[RolUsuario::Docente->value] ?? 0),
            'participantes' => (int) ($conteosPorRol[RolUsuario::Participante->value] ?? 0),
        ];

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
                'modulo' => 'Seguridad, Roles y Usuarios',
                'descripcion' => 'Control de cuentas de acceso, reasignación de roles y auditoría.',
                'admin' => 'Acceso Exclusivo: Modificar roles y supervisar usuarios',
                'docente' => 'Sin acceso a la configuración de usuarios ni roles',
                'participante' => 'Sin acceso a la configuración de usuarios ni roles',
            ],
        ];

        return Inertia::render('usuarios/Indice', [
            'usuarios' => $usuarios,
            'filtros' => [
                'busqueda' => $busqueda,
                'rol' => $rolSeleccionado,
            ],
            'estadisticas' => $estadisticas,
            'matriz_permisos' => $matrizPermisos,
            'roles' => [
                ['valor' => 'admin', 'etiqueta' => 'Administrador', 'descripcion' => 'Control total sobre el sistema, cursos, actas y roles.'],
                ['valor' => 'docente', 'etiqueta' => 'Docente / Instructor', 'descripcion' => 'Dicta cursos asignados, proyecta QR, registra asistencia, avisos y notas.'],
                ['valor' => 'participante', 'etiqueta' => 'Participante / Alumno', 'descripcion' => 'Se inscribe, asiste por QR, recibe avisos y descarga certificados.'],
            ],
        ]);
    }

    /**
     * Actualiza el rol institucional de un usuario protegiendo al último administrador activo.
     */
    public function actualizarRol(ActualizarRolUsuarioRequest $solicitud, Usuario $usuario): RedirectResponse
    {
        /** @var Usuario $usuarioActual */
        $usuarioActual = $solicitud->user();
        $datosValidados = $solicitud->validated();
        $nuevoRol = (string) $datosValidados['rol'];
        $rolEnum = RolUsuario::from($nuevoRol);

        $actualizado = DB::transaction(function () use ($usuario, $usuarioActual, $rolEnum): bool {
            if ($usuario->id === $usuarioActual->id && $rolEnum !== RolUsuario::Admin) {
                $cantidadAdministradores = Usuario::query()
                    ->where('rol', RolUsuario::Admin->value)
                    ->lockForUpdate()
                    ->count();

                if ($cantidadAdministradores <= 1) {
                    return false;
                }
            }

            $usuarioBloqueado = Usuario::query()
                ->whereKey($usuario->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $usuarioBloqueado->rol = $rolEnum;
            $usuarioBloqueado->save();

            return true;
        });

        if (! $actualizado) {
            return back()->with('error', 'Operación denegada: eres el único administrador del sistema. Asigna primero otro administrador.');
        }

        $etiquetaRol = $rolEnum->etiqueta();

        return back()->with('success', "El rol de {$usuario->name} fue actualizado exitosamente a '{$etiquetaRol}'.");
    }
}

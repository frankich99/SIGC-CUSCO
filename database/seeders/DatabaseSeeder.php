<?php

namespace Database\Seeders;

use App\Enums\EstadoCurso;
use App\Enums\RolUsuario;
use App\Enums\UnidadMunicipal;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\MarcaAsistencia;
use App\Models\MaterialCurso;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use App\Services\ServicioCertificado;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Puebla la base de datos con usuarios, cursos, inscripciones, asistencias y certificados iniciales.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->warn('DatabaseSeeder omitido en producción para evitar crear cuentas de demostración.');

            return;
        }

        $administrador = Usuario::firstOrCreate(
            ['email' => 'heall2099@gmail.com'],
            [
                'name' => 'Franki',
                'paterno' => 'Choquenaira',
                'materno' => 'Quispe',
                'dni' => '13396200',
                'unidad_organica' => UnidadMunicipal::OTI->value,
                'cargo' => 'Líder Técnico OTI',
                'regimen_laboral' => 'CAS',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );
        if ($administrador->rol !== RolUsuario::SuperAdmin) {
            $administrador->forceFill(['rol' => RolUsuario::SuperAdmin])->save();
        }

        $docente1 = Usuario::firstOrCreate(
            ['email' => 'docente@sigc.unsaac.edu.pe'],
            [
                'name' => 'Aldo',
                'paterno' => 'Yaranga',
                'materno' => 'Achahui',
                'dni' => '10317900',
                'unidad_organica' => UnidadMunicipal::OTI->value,
                'cargo' => 'Especialista en Infraestructura OTI',
                'regimen_laboral' => 'CAS',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );
        if ($docente1->rol !== RolUsuario::Docente) {
            $docente1->forceFill(['rol' => RolUsuario::Docente])->save();
        }

        $docente2 = Usuario::firstOrCreate(
            ['email' => 'carolay@sigc.unsaac.edu.pe'],
            [
                'name' => 'Carolay',
                'paterno' => 'Ccama',
                'materno' => 'Enriquez',
                'dni' => '21092100',
                'unidad_organica' => UnidadMunicipal::SOMA->value,
                'cargo' => 'Coordinadora SOMA',
                'regimen_laboral' => 'D.L. 728',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );
        if ($docente2->rol !== RolUsuario::Docente) {
            $docente2->forceFill(['rol' => RolUsuario::Docente])->save();
        }

        $alumno = Usuario::firstOrCreate(
            ['email' => 'alumno@sigc.unsaac.edu.pe'],
            [
                'name' => 'Juan',
                'paterno' => 'Perez',
                'materno' => 'Condori',
                'dni' => '70123456',
                'unidad_organica' => UnidadMunicipal::RRHH->value,
                'cargo' => 'Asistente de Recursos Humanos',
                'regimen_laboral' => 'CAS',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );
        if ($alumno->rol !== RolUsuario::Participante) {
            $alumno->forceFill(['rol' => RolUsuario::Participante])->save();
        }

        $inicioCurso1 = Carbon::now()->subDays(30)->startOfDay();
        $finCurso1 = Carbon::now()->subDays(10)->startOfDay();
        $cierreActaCurso1 = $finCurso1->copy()->setTime(17, 0, 0);

        $curso1 = Curso::updateOrCreate(
            ['codigo' => 'SIGC-2026-001'],
            [
                'codigo_pdp' => 'PDP-2026-001',
                'anio_pdp' => 2026,
                'categoria_pdp' => 'Competencias Digitales y Gestión Documental',
                'modalidad' => 'presencial',
                'tipo_curso' => 'interno',
                'titulo' => 'Desarrollo Web Moderno con Laravel 13 e Inertia Vue',
                'institucion' => 'Municipalidad Distrital de San Jerónimo',
                'descripcion' => 'Aprende a construir aplicaciones web completas utilizando la arquitectura monolítica moderna con Laravel 13, Inertia v3 y Vue 3.',
                'docente_id' => $docente1->id,
                'nombre_docente' => $docente1->nombre_completo,
                'fecha_inicio' => $inicioCurso1->format('Y-m-d'),
                'fecha_fin' => $finCurso1->format('Y-m-d'),
                'horas' => 40,
                'total_sesiones' => 4,
                'porcentaje_asistencia_minima' => 75,
                'capacidad' => 30,
                'presupuesto_asignado' => 3500.00,
                'presupuesto_ejecutado' => 2800.00,
                'estado' => EstadoCurso::Concluido,
                'acta_cerrada_en' => $cierreActaCurso1,
                'acta_cerrada_por' => $administrador->id,
            ],
        );

        Curso::updateOrCreate(
            ['codigo' => 'SIGC-2026-002'],
            [
                'codigo_pdp' => 'PDP-2026-002',
                'anio_pdp' => 2026,
                'categoria_pdp' => 'Seguridad y Salud en el Trabajo (SOMA)',
                'modalidad' => 'presencial',
                'tipo_curso' => 'interno',
                'titulo' => 'Seguridad en el Trabajo, Primeros Auxilios y Ergonomía Municipal',
                'institucion' => 'Municipalidad Distrital de San Jerónimo',
                'descripcion' => 'Taller obligatorio SOMA de prevención de riesgos laborales y ergonomía para servidores de todas las áreas.',
                'docente_id' => $docente2->id,
                'nombre_docente' => $docente2->nombre_completo,
                'fecha_inicio' => now()->addDays(10)->format('Y-m-d'),
                'fecha_fin' => now()->addDays(30)->format('Y-m-d'),
                'horas' => 30,
                'total_sesiones' => 4,
                'porcentaje_asistencia_minima' => 75,
                'capacidad' => 45,
                'presupuesto_asignado' => 2500.00,
                'presupuesto_ejecutado' => 2000.00,
                'estado' => EstadoCurso::Abierto,
            ],
        );

        $inicioCurso3 = now()->subDays(10)->startOfDay();

        $curso3 = Curso::updateOrCreate(
            ['codigo' => 'SIGC-2026-003'],
            [
                'codigo_pdp' => 'PDP-2026-003',
                'anio_pdp' => 2026,
                'categoria_pdp' => 'Gestión Pública y Cero Papel',
                'modalidad' => 'virtual',
                'tipo_curso' => 'interno',
                'enlace_reunion_virtual' => 'https://meet.google.com/mdsj-pdp-2026',
                'titulo' => 'Gestión Pública Digital, Cero Papel y Sistema de Trámite SGD',
                'institucion' => 'Municipalidad Distrital de San Jerónimo',
                'descripcion' => 'Capacitación oficial sobre interoperabilidad, firma digital y Sistema de Gestión Documental.',
                'docente_id' => $administrador->id,
                'nombre_docente' => $administrador->nombre_completo,
                'fecha_inicio' => $inicioCurso3->format('Y-m-d'),
                'fecha_fin' => now()->addDays(10)->format('Y-m-d'),
                'horas' => 20,
                'total_sesiones' => 4,
                'porcentaje_asistencia_minima' => 75,
                'capacidad' => 60,
                'presupuesto_asignado' => 1800.00,
                'presupuesto_ejecutado' => 1800.00,
                'estado' => EstadoCurso::EnCurso,
            ],
        );

        $inscripcion1 = Inscripcion::updateOrCreate(
            ['curso_id' => $curso1->id, 'dni' => '13396200'],
            [
                'usuario_id' => $administrador->id,
                'codigo_credencial' => Inscripcion::generarCodigoCredencial($curso1->id, '13396200'),
                'nombres' => mb_strtoupper($administrador->name),
                'paterno' => mb_strtoupper((string) $administrador->paterno),
                'materno' => mb_strtoupper((string) $administrador->materno),
                'correo' => $administrador->email,
                'telefono' => '984123456',
                'unidad_organica' => $administrador->unidad_organica,
                'cargo' => $administrador->cargo,
                'regimen_laboral' => $administrador->regimen_laboral,
                'estado' => 'aprobado',
                'sesiones_asistidas' => 4,
                'nota_final' => 20.00,
                'certificado_emitido_en' => $cierreActaCurso1,
            ],
        );
        $inscripcion1->setRelation('curso', $curso1);
        $inscripcion1->codigo_credencial = $inscripcion1->getRawOriginal('codigo_credencial')
            ?: Inscripcion::generarCodigoCredencial($curso1->id, '13396200');
        $inscripcion1->codigo_certificado = ($inscripcion1->codigo_certificado && ! str_contains($inscripcion1->codigo_certificado, '13396200'))
            ? $inscripcion1->codigo_certificado
            : ServicioCertificado::generarCodigoCertificado($inscripcion1);
        $inscripcion1->hash_certificado = ServicioCertificado::firmar($inscripcion1);
        $inscripcion1->certificado_emitido_en = $cierreActaCurso1;
        $inscripcion1->save();

        $inscripcion2 = Inscripcion::updateOrCreate(
            ['curso_id' => $curso1->id, 'dni' => '70123456'],
            [
                'usuario_id' => $alumno->id,
                'codigo_credencial' => Inscripcion::generarCodigoCredencial($curso1->id, '70123456'),
                'nombres' => mb_strtoupper($alumno->name),
                'paterno' => mb_strtoupper((string) $alumno->paterno),
                'materno' => mb_strtoupper((string) $alumno->materno),
                'correo' => $alumno->email,
                'telefono' => '984000111',
                'unidad_organica' => $alumno->unidad_organica,
                'cargo' => $alumno->cargo,
                'regimen_laboral' => $alumno->regimen_laboral,
                'estado' => 'aprobado',
                'sesiones_asistidas' => 4,
                'nota_final' => 18.00,
                'certificado_emitido_en' => $cierreActaCurso1,
            ],
        );
        $inscripcion2->setRelation('curso', $curso1);
        $inscripcion2->codigo_credencial = $inscripcion2->getRawOriginal('codigo_credencial')
            ?: Inscripcion::generarCodigoCredencial($curso1->id, '70123456');
        $inscripcion2->codigo_certificado = ($inscripcion2->codigo_certificado && ! str_contains($inscripcion2->codigo_certificado, '70123456'))
            ? $inscripcion2->codigo_certificado
            : ServicioCertificado::generarCodigoCertificado($inscripcion2);
        $inscripcion2->hash_certificado = ServicioCertificado::firmar($inscripcion2);
        $inscripcion2->certificado_emitido_en = $cierreActaCurso1;
        $inscripcion2->save();

        $inscripcion3 = Inscripcion::updateOrCreate(
            ['curso_id' => $curso3->id, 'dni' => '70123456'],
            [
                'usuario_id' => $alumno->id,
                'codigo_credencial' => Inscripcion::generarCodigoCredencial($curso3->id, '70123456'),
                'nombres' => mb_strtoupper($alumno->name),
                'paterno' => mb_strtoupper((string) $alumno->paterno),
                'materno' => mb_strtoupper((string) $alumno->materno),
                'correo' => $alumno->email,
                'telefono' => '984000111',
                'unidad_organica' => $alumno->unidad_organica,
                'cargo' => $alumno->cargo,
                'regimen_laboral' => $alumno->regimen_laboral,
                'estado' => 'en_curso',
                'sesiones_asistidas' => 2,
            ],
        );
        if (empty($inscripcion3->getRawOriginal('codigo_credencial'))) {
            $inscripcion3->update([
                'codigo_credencial' => Inscripcion::generarCodigoCredencial($curso3->id, '70123456'),
            ]);
        }

        MaterialCurso::firstOrCreate(
            [
                'curso_id' => $curso1->id,
                'titulo' => 'Manual de Arquitectura Limpia con Laravel 13 (MDSJ)',
            ],
            [
                'tipo' => 'documento',
                'enlace' => 'https://transparencia.munisanjeronimo.gob.pe/pdp/manual-laravel-mdsj.pdf',
                'descripcion' => 'Guía técnica institucional de buenas prácticas de desarrollo.',
            ],
        );

        MaterialCurso::firstOrCreate(
            [
                'curso_id' => $curso3->id,
                'titulo' => 'Grabación de Sesión Virtual: Cero Papel y Sistema de Trámite SGD',
            ],
            [
                'tipo' => 'video',
                'enlace' => 'https://youtube.com/watch?v=mdsj-pdp-demo',
                'descripcion' => 'Grabación completa de la capacitación sincrónica.',
            ],
        );

        $desplazamientosCurso1 = [1 => 0, 2 => 6, 3 => 12, 4 => 18];

        foreach ([$inscripcion1, $inscripcion2] as $inscripcion) {
            foreach ($desplazamientosCurso1 as $sesion => $diasDespues) {
                $fechaSesion = $inicioCurso1->copy()->addDays($diasDespues);
                $horaEntrada = $fechaSesion->copy()->setTime(8, 10, 0);
                $horaSalida = $fechaSesion->copy()->setTime(12, 10, 0);

                MarcaAsistencia::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->id,
                        'numero_sesion' => $sesion,
                        'tipo' => MarcaAsistencia::TIPO_ENTRADA,
                    ],
                    [
                        'curso_id' => $curso1->id,
                        'origen' => MarcaAsistencia::ORIGEN_QR,
                        'marcado_en' => $horaEntrada,
                        'registrado_por' => $administrador->id,
                    ],
                );

                MarcaAsistencia::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->id,
                        'numero_sesion' => $sesion,
                        'tipo' => MarcaAsistencia::TIPO_SALIDA,
                    ],
                    [
                        'curso_id' => $curso1->id,
                        'origen' => MarcaAsistencia::ORIGEN_QR,
                        'marcado_en' => $horaSalida,
                        'registrado_por' => $administrador->id,
                    ],
                );

                RegistroAsistencia::updateOrCreate(
                    [
                        'curso_id' => $curso1->id,
                        'inscripcion_id' => $inscripcion->id,
                        'numero_sesion' => $sesion,
                    ],
                    [
                        'estado' => 'presente',
                        'metodo' => 'qr_proyeccion',
                        'hora_entrada' => $horaEntrada,
                        'hora_salida' => $horaSalida,
                        'minutos_asistidos' => 240,
                        'minutos_presente' => 240,
                        'registrado_en' => $horaSalida,
                        'registrado_por' => $administrador->id,
                    ],
                );
            }
        }

        $desplazamientosCurso3 = [1 => 2, 2 => 6];

        foreach ($desplazamientosCurso3 as $sesion => $diasDespues) {
            $fechaSesion = $inicioCurso3->copy()->addDays($diasDespues);
            $horaEntrada = $fechaSesion->copy()->setTime(9, 0, 0);
            $horaSalida = $fechaSesion->copy()->setTime(13, 0, 0);

            MarcaAsistencia::updateOrCreate(
                [
                    'inscripcion_id' => $inscripcion3->id,
                    'numero_sesion' => $sesion,
                    'tipo' => MarcaAsistencia::TIPO_ENTRADA,
                ],
                [
                    'curso_id' => $curso3->id,
                    'origen' => MarcaAsistencia::ORIGEN_QR,
                    'marcado_en' => $horaEntrada,
                    'registrado_por' => $administrador->id,
                ],
            );

            MarcaAsistencia::updateOrCreate(
                [
                    'inscripcion_id' => $inscripcion3->id,
                    'numero_sesion' => $sesion,
                    'tipo' => MarcaAsistencia::TIPO_SALIDA,
                ],
                [
                    'curso_id' => $curso3->id,
                    'origen' => MarcaAsistencia::ORIGEN_QR,
                    'marcado_en' => $horaSalida,
                    'registrado_por' => $administrador->id,
                ],
            );

            RegistroAsistencia::updateOrCreate(
                [
                    'curso_id' => $curso3->id,
                    'inscripcion_id' => $inscripcion3->id,
                    'numero_sesion' => $sesion,
                ],
                [
                    'estado' => 'presente',
                    'metodo' => 'qr_proyeccion',
                    'hora_entrada' => $horaEntrada,
                    'hora_salida' => $horaSalida,
                    'minutos_asistidos' => 240,
                    'minutos_presente' => 240,
                    'registrado_en' => $horaSalida,
                    'registrado_por' => $administrador->id,
                ],
            );
        }
    }
}

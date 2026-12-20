<?php

namespace Database\Seeders;

use App\Enums\EstadoCurso;
use App\Enums\RolUsuario;
use App\Enums\UnidadMunicipal;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\MaterialCurso;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use App\Services\ServicioCertificado;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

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
                'rol' => RolUsuario::Admin,
                'unidad_organica' => UnidadMunicipal::OTI->value,
                'cargo' => 'Líder Técnico OTI',
                'regimen_laboral' => 'CAS',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );

        $docente1 = Usuario::firstOrCreate(
            ['email' => 'docente@sigc.unsaac.edu.pe'],
            [
                'name' => 'Aldo',
                'paterno' => 'Yaranga',
                'materno' => 'Achahui',
                'dni' => '10317900',
                'rol' => RolUsuario::Docente,
                'unidad_organica' => UnidadMunicipal::OTI->value,
                'cargo' => 'Especialista en Infraestructura OTI',
                'regimen_laboral' => 'CAS',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );

        $docente2 = Usuario::firstOrCreate(
            ['email' => 'carolay@sigc.unsaac.edu.pe'],
            [
                'name' => 'Carolay',
                'paterno' => 'Ccama',
                'materno' => 'Enriquez',
                'dni' => '21092100',
                'rol' => RolUsuario::Docente,
                'unidad_organica' => UnidadMunicipal::SOMA->value,
                'cargo' => 'Coordinadora SOMA',
                'regimen_laboral' => 'D.L. 728',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );

        $alumno = Usuario::firstOrCreate(
            ['email' => 'alumno@sigc.unsaac.edu.pe'],
            [
                'name' => 'Juan',
                'paterno' => 'Perez',
                'materno' => 'Condori',
                'dni' => '70123456',
                'rol' => RolUsuario::Participante,
                'unidad_organica' => UnidadMunicipal::RRHH->value,
                'cargo' => 'Asistente de Recursos Humanos',
                'regimen_laboral' => 'CAS',
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );

        $curso1 = Curso::firstOrCreate(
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
                'fecha_inicio' => now()->addDays(5)->format('Y-m-d'),
                'fecha_fin' => now()->addDays(25)->format('Y-m-d'),
                'horas' => 40,
                'total_sesiones' => 4,
                'porcentaje_asistencia_minima' => 75,
                'capacidad' => 30,
                'presupuesto_asignado' => 3500.00,
                'presupuesto_ejecutado' => 2800.00,
                'estado' => EstadoCurso::Abierto,
            ],
        );

        Curso::firstOrCreate(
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

        $curso3 = Curso::firstOrCreate(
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
                'fecha_inicio' => now()->subDays(10)->format('Y-m-d'),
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

        $inscripcion1 = Inscripcion::firstOrCreate(
            ['curso_id' => $curso1->id, 'dni' => '13396200'],
            [
                'usuario_id' => $administrador->id,
                'nombres' => 'FRANKI',
                'paterno' => 'CHOQUENAIRA',
                'materno' => 'QUISPE',
                'correo' => 'heall2099@gmail.com',
                'telefono' => '984123456',
                'unidad_organica' => UnidadMunicipal::OTI->value,
                'cargo' => 'Líder Técnico OTI',
                'regimen_laboral' => 'CAS',
                'estado' => 'aprobado',
                'sesiones_asistidas' => 4,
                'nota_final' => 20.00,
                'codigo_certificado' => 'CERT-2026-13396200',
                'certificado_emitido_en' => now(),
            ],
        );
        $inscripcion1->setRelation('curso', $curso1);
        $inscripcion1->update(['hash_certificado' => ServicioCertificado::firmar($inscripcion1)]);

        $inscripcion2 = Inscripcion::firstOrCreate(
            ['curso_id' => $curso1->id, 'dni' => '70123456'],
            [
                'usuario_id' => $alumno->id,
                'nombres' => 'JUAN CARLOS',
                'paterno' => 'PEREZ',
                'materno' => 'CONDORI',
                'correo' => 'alumno@sigc.unsaac.edu.pe',
                'telefono' => '984000111',
                'unidad_organica' => UnidadMunicipal::RRHH->value,
                'cargo' => 'Asistente de Recursos Humanos',
                'regimen_laboral' => 'CAS',
                'estado' => 'aprobado',
                'sesiones_asistidas' => 4,
                'nota_final' => 18.00,
                'codigo_certificado' => 'CERT-2026-70123456',
                'certificado_emitido_en' => now(),
            ],
        );
        $inscripcion2->setRelation('curso', $curso1);
        $inscripcion2->update(['hash_certificado' => ServicioCertificado::firmar($inscripcion2)]);

        Inscripcion::firstOrCreate(
            ['curso_id' => $curso3->id, 'dni' => '70123456'],
            [
                'usuario_id' => $alumno->id,
                'nombres' => 'JUAN CARLOS',
                'paterno' => 'PEREZ',
                'materno' => 'CONDORI',
                'correo' => 'alumno@sigc.unsaac.edu.pe',
                'telefono' => '984000111',
                'estado' => 'en_curso',
                'sesiones_asistidas' => 2,
            ],
        );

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

        foreach ([$inscripcion1, $inscripcion2] as $inscripcion) {
            for ($sesion = 1; $sesion <= 4; $sesion++) {
                RegistroAsistencia::firstOrCreate(
                    [
                        'curso_id' => $curso1->id,
                        'inscripcion_id' => $inscripcion->id,
                        'numero_sesion' => $sesion,
                    ],
                    [
                        'estado' => 'presente',
                        'metodo' => 'qr_proyeccion',
                        'hora_entrada' => now()->setTime(8, 10, 0),
                        'hora_salida' => now()->setTime(12, 10, 0),
                        'minutos_asistidos' => 240,
                        'minutos_presente' => 240,
                        'registrado_en' => now(),
                        'registrado_por' => $administrador->id,
                    ],
                );
            }
        }
    }
}

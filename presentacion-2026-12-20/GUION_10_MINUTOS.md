# Guion de Sustentación — SIGC-CUSCO (Máximo 10:00 min)

**Fecha:** 20 de diciembre de 2026  
**Curso:** IF614 — Ingeniería de Software I (UNSAAC)  
**Presentación interactiva:** abrir `index.html` en Chrome/Edge (funciona 100 % sin Internet).  
**Atajos clave en proyector:** `← / → / Espacio` avanzar · `F` pantalla completa · `N` ver guion · `T` tema claro/oscuro · `P` iniciar/pausar reloj · `G` vista de diapositivas · clic en imagen para ampliar.

---

## Reparto sugerido del tiempo (Equipo de 3 — 10:00 exactos)

| Integrante                                         | Diapositivas   | Tiempo | Foco                                          |
| :------------------------------------------------- | :------------- | :----: | :-------------------------------------------- |
| **Noe Franklin Choquenaira (PO / Seguridad / CI)** | 1, 2, 8, 9, 12 | `3:55` | Apertura, OWASP ZAP, bugs críticos, cierre    |
| **Carolay Ccama (Frontend / PDP / QA)**            | 3, 4, 11       | `2:20` | Stack real, módulos en acción, impacto AG-C01 |
| **Aldo Yaranga (SM / QR / DNI / Offline)**         | 5, 6, 7, 10    | `3:45` | Offline, Regla de Tres, Jira `SC`, CI/CD      |

---

## Guion diapositiva por diapositiva

### Diapositiva 1 — Portada (`0:00 – 0:30` · 30 s · Franki)

> «Buenos días docentes. Presentamos **SIGC-CUSCO**, el Sistema Integral de Gestión de Capacitaciones desarrollado para la Oficina de Tecnologías de la Información de la Municipalidad Distrital de San Jerónimo, bajo el marco Scrum y el atributo AG-C01. En estos 10 minutos mostraremos la arquitectura, la planificación calibrada en Jira, la auditoría OWASP ZAP y los resultados de calidad verificados.»

### Diapositiva 2 — Problema y Objetivos (`0:30 – 1:15` · 45 s · Franki)

> «La gestión tradicional en capacitaciones enfrenta cuatro problemas: sobrecupos por control manual, fraude de asistencia reenviando fotos de QR, pérdida de marcas cuando cae Internet en auditorios, y diplomas fáciles de adulterar. SIGC-CUSCO resuelve los cuatro de extremo a extremo, alineado al PDP de SERVIR y con política Cero Papel.»

### Diapositiva 3 — Arquitectura y Stack Real (`1:15 – 2:00` · 45 s · Carolay)

> «El sistema opera sobre **Laravel 13**, **PHP 8.3**, **Vue 3 con Inertia v3 y TypeScript**, **MySQL 8.x** y almacenamiento local **IndexedDB (`idb`)**. Además usamos Wayfinder para rutas tipadas, bloqueos pesimistas `lockForUpdate()`, firmas HMAC-SHA-256 _fail-closed_ y cabeceras CSP3 con _nonce_ y hashes SRI SHA-384.»

### Diapositiva 4 — Módulos Clave en Acción (`2:00 – 3:00` · 60 s · Carolay)

> «Aquí vemos cuatro capturas reales del sistema desplegado: el catálogo público con vacantes reales, la vista de aula del curso con proyector QR y gestión de sesiones, el acta oficial A4 lista para impresión tras el cierre inmutable, y el portal público de verificación de certificados con enmascaramiento parcial de DNI.»

### Diapositiva 5 — Resiliencia Offline y Asistencia (`3:00 – 3:50` · 50 s · Aldo)

> «Para auditorios con red inestable implementamos dos defensas: primero, QR dinámico firmado de 5 minutos autorrenovable; segundo, un kiosco de ingreso/salida para lector de DNI con umbral de 80 % de permanencia y cola **atómica** en IndexedDB (`encolarMarcaAtomica()`), sincronizada por lotes idempotentes con `client_uuid` y reintentos automáticos.»

### Diapositiva 6 — Sprint Planning y Regla de Tres (`3:50 – 4:50` · 60 s · Aldo)

> «Aplicamos directamente el método de calibración de pizarra: si en Sprint 1 con 240 horas se completaron 13 PH de 21 comprometidos, para un Sprint 2 de 160 horas escalamos con regla de tres: `160/240 × 13 = 8.67`, redondeando conservadoramente a **8 PH**. Al auditar Jira descubrimos doble conteo en `SC Sprint 4`: reportaba 125 SP brutos por incluir padres e hijas a la vez; los **SP hoja reales** son **86 SP** en Sprint 4 y **114 SP** en total.»

### Diapositiva 7 — Jira `SC` Unificado y Burndown (`4:50 – 5:50` · 60 s · Aldo)

> «Dejamos Jira `SC` (tablero 136) completamente unificado y coherente con el código en `main`: **4 de 4 sprints cerrados** con `Sprint Goal` oficial, **50 de 53 ítems en `Listo`**, escala **100 % Fibonacci** (`SC-41 = 5 SP`, `SC-42 = 3 SP`, total combinado intacto), y **brecha = 0** en el Burndown. Solo permanecen en `Por hacer` `SC-29/30` (multi-tenant v2.0 pospuesto por OTI-MDSJ) y `SC-17` (épica de prueba vacía, no eliminada).»

### Diapositiva 8 — Seguridad DAST: OWASP ZAP 2.17.1 (`5:50 – 7:00` · 70 s · Franki)

> «Ejecutamos análisis dinámico con **OWASP ZAP 2.17.1** sobre la aplicación local y detectamos 9 alertas iniciales: **1 Alta, 3 Medias, 4 Bajas y 1 Informativa**. Mitigamos el **100 % de las alertas de riesgo Alto, Medio y Bajo**: suprimimos `X-Powered-By` (CWE-1395), implementamos CSP3 estricta con _nonce_, SRI SHA-384, `X-Frame-Options`, `nosniff`, `Permissions-Policy`, COOP/CORP, eliminamos la cookie `XSRF-TOKEN` reemplazándola por `ValidarTokenCsrfSinCookie`, y blindamos `server.php` y `.htaccess`.»

### Diapositiva 9 — Auditoría Profunda y Bugs Críticos (`7:00 – 7:50` · 50 s · Franki)

> «Además, las pruebas que escribimos detectaron **tres bugs reales críticos** que corregimos antes del cierre: primero, `GET /settings/security` daba **HTTP 500** por `passkeys.usuario_id` en lugar de `user_id`; segundo, `Auth::logout()` tras `delete()` reinsertaba la cuenta eliminada por `cycleRememberToken()`; y tercero, en MySQL 8.4 las notificaciones masivas duplicaban correos si una fila sin usuario salía antes de la vinculada. También protegimos `DatabaseSeeder` para producción.»

### Diapositiva 10 — Calidad, Pruebas y GitHub Actions (`7:50 – 8:45` · 55 s · Aldo)

> «Todo corre en un pipeline paralelo de **GitHub Actions** obligatorio bajo **Ruleset `26886729`** que protege `main` contra push directo y force-push: **287 pruebas Pest** con **1 642 aserciones** sobre MySQL 8.4, **163 pruebas Vitest** en 14 suites (**450 pruebas en total**), PHPStan nivel 7 con 0 errores, Laravel Pint, `vp check`, `vue-tsc` y build SRI SHA-384. Los Pull Requests #6 al #10 pasaron todos en verde.»

### Diapositiva 11 — Impacto AG-C01 y Legal (`8:45 – 9:20` · 35 s · Carolay)

> «Frente al atributo **AG-C01**, SIGC-CUSCO cumple minimización y privacidad de la **Ley N.° 29733** (ocultando notas y DNI completo a terceros), se alinea al D.L. 1412, Ley N.° 27269 y PDP SERVIR, y elimina impresiones físicas alineándose a los **ODS 4, 8, 9, 12 y 16**.»

### Diapositiva 12 — Conclusiones y Hoja de Ruta (`9:20 – 10:00` · 40 s · Franki)

> «En resumen: sistema funcional, 450 pruebas automatizadas, 0 vulnerabilidades activas en OWASP ZAP, Jira `SC` unificado al 100 % y `main` protegido con CI verde. Como trabajo futuro quedan la actualización planificada de dependencias reportadas por `composer/npm audit` (`vite`, `ws`), `expose_php = Off` en servidor productivo, pruebas físicas con los dos lectores USB de DNI en la MDSJ y la evolución multi-tenant v2.0. Muchas gracias, quedamos atentos a sus preguntas.»

---

## Respuestas rápidas para preguntas del jurado (Q&A)

1. **¿Por qué `SC-29` y `SC-30` siguen en `Por hacer`?**  
   Porque la reunión con la OTI de la MDSJ (20/10/2026) priorizó un modelo uni-institucional; marcar como terminadas historias no implementadas rompería la honestidad de la trazabilidad.
2. **¿Por qué el `composer audit` / `npm audit` sale con advertencia en CI?**  
   Es un job informativo (`continue-on-error: true`) creado expresamente para dar visibilidad temprana sin bloquear entregas; los avisos (`vite` dev server, `ws`, paquetes Composer) están documentados para actualizarse en una PR controlada.
3. **¿Cómo garantizan que nadie haga push directo a `main`?**  
   Con el **Ruleset `26886729`** (`Active`) + `.github/CODEOWNERS`, que exige PR, revisión y aprobación del gate `Pruebas Unitarias, Integración y Calidad (PHP 8.3 + MySQL 8.4 + Vue 3)`.
4. **¿Qué pasa si cae Internet durante un registro con lector de DNI?**  
   El kiosco valida los 8 dígitos, encola la marca con UUID en una transacción atómica IndexedDB (`idb`) y sincroniza automáticamente al reconectar en lotes idempotentes de hasta 50 marcas sin duplicados.

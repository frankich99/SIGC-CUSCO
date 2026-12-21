# Guion Corto y Preciso — SIGC-CUSCO (10:00 exactos)

**13 diapositivas · 600 s exactos · 100 % offline** (`index.html`).  
**Atajos:** `←/→/Espacio` navegar · `F` pantalla completa · `P` reloj `10:00` · `N` guion · `T` tema · `G` mapa · clic en imagen = zoom.

---

## Reparto (10:00)

| Integrante                         | Diapositivas       | Tiempo |
| :--------------------------------- | :----------------- | :----: |
| **Franki** (PO / Seguridad / CI)   | 1, 2, 8, 9, 10, 13 | `4:15` |
| **Carolay** (Frontend / PDP / QA)  | 3, 4, 11           | `2:15` |
| **Aldo** (SM / QR / DNI / Offline) | 5, 6, 7, 12        | `3:30` |

---

## Guion ultracorto por slide

1. **Portada (`0:00–0:25` · 25 s · Franki):** «Presentamos **SIGC-CUSCO** para la OTI de la MDSJ bajo Scrum y AG-C01: arquitectura, planificación Jira, OWASP ZAP, riesgos, ISO y calidad CI.»
2. **Problema y Solución (`0:25–1:00` · 35 s · Franki):** «Resolvemos cuatro dolores: sobrecupo, fraude por fotos de QR, cortes de red en auditorio y diplomas alterables, priorizando PDP–SERVIR tras la reunión OTI–MDSJ.»
3. **Arquitectura (`1:00–1:40` · 40 s · Carolay):** «Stack real verificado: **Laravel 13**, **PHP 8.3**, **Vue 3 + Inertia v3 + TS**, **MySQL 8.x** e **`idb`**, corrigiendo el borrador antiguo.»
4. **Demo visual (`1:40–2:30` · 50 s · Carolay):** «Cuatro pantallas reales: catálogo con vacantes reales, aula con QR/padrón, acta A4 inmutable y portal público HMAC-SHA-256.»
5. **Offline / DNI (`2:30–3:15` · 45 s · Aldo):** «QR firmado de 5 min autorrenovable + kiosco DNI (80 % permanencia) + cola atómica IndexedDB idempotente por `client_uuid` en lotes de 50.»
6. **Regla de Tres (`3:15–4:05` · 50 s · Aldo):** «Calibración de pizarra: S1 (240 h) completó 13 PH → S2 (160 h) = `⌊(160/240)×13⌋ = 8 PH`. Depuramos Jira: 125 brutos → **86 SP hoja reales**.»
7. **Jira `SC` & Burndown (`4:05–4:55` · 50 s · Aldo):** «**4/4 sprints cerrados**, **50/53 `Listo`**, **100 % Fibonacci** (`SC-41=5, SC-42=3`) y **Brecha = 0**. Solo `SC-17/29/30` quedan en `Por hacer` justificados.»
8. **OWASP ZAP (`4:55–5:50` · 55 s · Franki):** «DAST ZAP 2.17.1: de 9 alertas a **0 Alto/Medio/Bajo**. Sin `X-Powered-By`, CSP3 _nonce_, SRI SHA-384, sin cookie `XSRF-TOKEN` y `server.php` blindado.»
9. **Bugs críticos (`5:50–6:35` · 45 s · Franki):** «Tres bugs reales eliminados: HTTP 500 de `passkeys.usuario_id`, resurrección en `Auth::logout()` y correos duplicados sin `ORDER BY` en MySQL 8.4.»
10. **Riesgos y Contingencia (`6:35–7:30` · 55 s · Franki):** «Seis riesgos (`R-01`..`R-06`, marco **ISO/IEC 31000**): cada uno tiene control preventivo y contingencia reactiva — desde rotar `SIGC_SIGNING_KEY` o reabrir acta solo `admin`, hasta modo manual DNI y rollback por PR.»
11. **ISO, OWASP y Legal (`7:30–8:15` · 45 s · Carolay):** «Alineados (sin reclamar certificación externa) a **ISO/IEC 25010**, **27001/27002**, **31000** y **27701**, **OWASP Top 10 / ZAP**, **Ley N.° 29733**, **D.L. 1412**, **Ley N.° 27269** y **ODS 4, 8, 9, 12 y 16**.»
12. **450 Pruebas y CI (`8:15–9:10` · 55 s · Aldo):** «`main` protegido con **Ruleset `26886729`**: **287 Pest (1 642 aserciones)** + **163 Vitest (14 suites)**, PHPStan N7 (`0` errores), Pint, `vp check`, `vue-tsc` y build SRI.»
13. **Cierre y Q&A (`9:10–10:00` · 50 s · Franki):** «v1.0 cerrada con evidencia en GitHub, Jira y PDF (62 págs.). Hoja de ruta v2.0: actualizar deps (`vite`, `ws`, Composer), `expose_php=Off`, 2 lectores USB físicos en MDSJ y multi-tenant SaaS. Gracias.»

---

## Q&A rápido

- **¿Por qué dicen «alineado a ISO» y no «certificado»?** Porque usamos sus controles como guía de ingeniería verificable, sin auditoría externa certificadora.
- **¿Qué pasa si cae el servidor o la red?** Dump diario + migraciones versionadas + PRs atómicos en `main` para _rollback_, y kiosco IndexedDB con registro manual de respaldo en puerta.
- **¿Por qué `SC-29/30` siguen `Por hacer`?** Pospuestos a v2.0 SaaS tras el pivote uni-institucional con OTI–MDSJ (20/10/2026).

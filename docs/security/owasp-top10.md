# OWASP Top 10 (2021) aplicado

Mapa entre las diez categorías y los controles que existen hoy en VMatch.
La columna «Evidencia» apunta al código o a la prueba que demuestra el control;
la columna «Siguiente paso» recoge lo que todavía falta.

| Categoría | Estado | Controles y evidencia | Siguiente paso |
| --- | --- | --- | --- |
| **A01 Broken Access Control** | Cumple | Middleware `role:*` en cada panel (`routes/web.php`), propiedad de postulaciones (`OngPanelController::autorizarPostulacion`), consultas por `user_id`/`organizacion_id`, API por scopes (`AuthenticateApiClient`). Pruebas: `AccesoPorRolTest`, `PanelOngTest`, `AssistantApiTest`. | Añadir pruebas de autorización para cada nuevo endpoint de escritura. |
| **A02 Cryptographic Failures** | Parcial | Contraseñas con `bcrypt`, tokens de API guardados como SHA-256, sesión y CSRF de Laravel, secretos en `.env`. | Exigir 12 caracteres y comprobar contraseñas filtradas; valorar MFA para admin. |
| **A03 Injection** | Cumple | Eloquent y bindings en toda la aplicación; Blade escapa por defecto; salida del asistente limpiada; sin SQL concatenado. El laboratorio reproduce SQLi, XSS y mass assignment y sus pruebas de regresión los bloquean. | Semgrep `p/php` en CI y revisión de cualquier `DB::raw`. |
| **A04 Insecure Design** | Parcial | Modelo STRIDE, casos de abuso, límites de negocio, confirmación de escrituras del asistente y demo de solo lectura. | Revisar el modelo en cada cambio de rol o integración. |
| **A05 Security Misconfiguration** | Parcial | `APP_DEBUG=false` en el ejemplo, laboratorio apagado por defecto, demo con escrituras bloqueadas, cookies configurables por entorno. | Añadir CSP, HSTS y `X-Frame-Options`; automatizar la revisión de configuración con Trivy. |
| **A06 Vulnerable and Outdated Components** | Cumple | Dependabot semanal, `composer audit`, Trivy sobre el árbol de dependencias y análisis de acciones de GitHub. | Generar SBOM y firmar artefactos si se publica una imagen. |
| **A07 Identification and Authentication Failures** | Cumple | Throttle de login, mensajes genéricos, regeneración de sesión, bloqueo de cuentas, tokens con rol vigente y revocación. | MFA para administración. |
| **A08 Software and Data Integrity Failures** | Parcial | Dependencias fijadas por `composer.lock`, acciones de CI con versión, revisión de PR y gitleaks contra secretos. | Fijar acciones por SHA y añadir `dependency-review` en PR. |
| **A09 Security Logging and Monitoring Failures** | Parcial | `audit_logs` para acciones admin, `chatbot_traces`, `chatbot_tool_calls`, `integration_deliveries`; logs con `request_id`. | Alertas sobre fallos de login, bloqueos y errores 5xx; retención definida. |
| **A10 Server-Side Request Forgery** | Cumple | El modelo nunca decide URLs: CRM, calendario, mesa de ayuda, webhook y MCP salen de `config/integrations.php` y `CHATBOT_MCP_SERVERS`, con allowlist y HTTPS en producción. | Revisar cada nuevo driver HTTP. |

## Cómo se verificó

- **Revisión de código** de rutas, middleware, controladores, modelos y
  servicios del asistente.
- **Pruebas de autorización** existentes y las nuevas pruebas del laboratorio
  (`tests/Feature/SecurityLabTest.php`) que reproducen IDOR, SQLi, XSS y mass
  assignment.
- **Análisis automático** con Semgrep, gitleaks, Trivy, `composer audit` y ZAP
  baseline en el pipeline de `.github/workflows/security.yml`.
- **Modelo de amenazas** en `docs/security/threat-model.md` y checklist ASVS en
  `docs/security/asvs-checklist.md`.

## Lectura de los estados

- **Cumple**: el control está implementado y hay código o prueba que lo
  demuestra.
- **Parcial**: el control existe, pero depende de configuración o no cubre
  todos los casos.
- **Pendiente**: no está implementado; está registrado como deuda de seguridad.

Un «Parcial» no significa que la aplicación sea vulnerable por sí sola: indica
dónde mirar primero en la próxima revisión.

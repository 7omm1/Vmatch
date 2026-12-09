# Checklist OWASP ASVS 4.0.3 (nivel 2)

Aplicada sobre el código de `main`. Estados: **Cumple**, **Parcial**,
**Pendiente** y **No aplica**. Una fila «Parcial» no es un fallo abierto: indica
que el control existe pero no cubre todo el requisito o depende de la
configuración de despliegue.

## V1. Arquitectura, diseño y modelado de amenazas

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 1.1.1 Ciclo de vida de desarrollo seguro | Parcial | `docs/security/`, pipeline de CI y pruebas de regresión. Falta un proceso formal de revisión de diseño. |
| 1.4.1 Fronteras de confianza documentadas | Cumple | `docs/security/threat-model.md`, sección 4. |
| 1.5.1 Arquitectura por capas y controles centralizados | Cumple | Middleware en `bootstrap/app.php`, controladores delgados, servicios del asistente. |
| 1.9.1 Comunicaciones entre componentes autenticadas | Parcial | API con Bearer y MCP con allowlist; TLS depende del alojamiento. |
| 1.14.1 Configuración segregada por entorno | Parcial | `.env`, `config/*.php`, `.env.example` sin secretos. La demo y el laboratorio usan banderas propias. |

## V2. Autenticación

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 2.1.1 Contraseñas de al menos 12 caracteres | Parcial | `AuthController` exige 8; subirlo a 12 es una mejora pendiente. |
| 2.1.7 Comprobación contra contraseñas filtradas | Pendiente | No se consulta una lista de contraseñas comprometidas. |
| 2.2.1 Protección contra fuerza bruta | Cumple | `RateLimiter::for('login')`, 5 intentos/minuto por correo + IP. |
| 2.3.1 Autenticación de cuentas administrativas | Parcial | Cuenta admin sembrada con contraseña de entorno; sin MFA. |
| 2.4.1 Almacenamiento resistente a fuerza bruta | Cumple | `bcrypt` con coste 12 y cast `hashed`. |
| 2.10.1 Autenticación de servicios | Cumple | Tokens `vm_…` con hash SHA-256, scopes, caducidad y revocación. |

## V3. Gestión de sesión

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 3.1.1 Sin datos sensibles en la URL | Cumple | Fichas por slug; calendario con URL firmada y sin credenciales. |
| 3.2.1 Cookies con `Secure`, `HttpOnly` y `SameSite` | Parcial | `config/session.php` los soporta; `Secure` se activa en producción. |
| 3.3.1 Logout invalida la sesión | Cumple | `AuthController::logout` invalida y regenera el token CSRF. |
| 3.4.1 Autenticación basada en cookies del navegador | Cumple | Sesión de Laravel y CSRF en formularios. |
| 3.5.1 Tokens de servicio revocables | Cumple | `ApiClient`, estado vigente y revocación desde administración. |

## V4. Control de acceso

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 4.1.1 Principio de mínimo privilegio | Cumple | Middleware `role:*` por panel y comprobaciones de propiedad. |
| 4.1.2 Protección contra IDOR | Cumple | `OngPanelController::autorizarPostulacion`, consultas por `user_id`/`organizacion_id`. |
| 4.1.3 Principio de deny by default | Cumple | Rutas de admin y ONG cerradas por rol; API por scopes. |
| 4.2.1 Datos sensibles y APIs | Cumple | Tokens atados a rol y cuenta; el rol no se acepta del cuerpo. |
| 4.3.1 Interfaz administrativa separada | Cumple | Prefijo `/admin` con `role:admin`. |

## V5. Validación, sanitización y codificación

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 5.1.1 Validación positiva en servidor | Cumple | `$request->validate()` con tipos, longitudes y `Rule::in`. |
| 5.1.3 Lista blanca de caracteres y valores | Cumple | Regiones, sectores, ciclos, estados y estados de postulación. |
| 5.1.4 Datos estructurados validados | Cumple | Arrays de intereses y skills con límites y claves permitidas. |
| 5.2.1 Sanitización en el punto de uso | Cumple | Escape de Blade y limpieza de salida del asistente. |
| 5.3.1 Codificación de salida según contexto | Cumple | Blade `{{ }}` en vistas; JSON en API. |
| 5.3.4 Codificación consciente del contexto | Cumple | No se construye HTML con concatenación de entrada. |
| 5.5.1 Deserialización segura | Cumple | JSON de Laravel; no hay `unserialize` de entrada. |

## V6. Criptografía

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 6.2.1 Algoritmos criptográficos actuales | Cumple | `Hash`, `Crypt` y TLS del alojamiento; sin criptografía casera. |
| 6.2.2 Modos y parámetros seguros | Cumple | Bcrypt coste 12 y claves de Laravel. |
| 6.3.1 Aleatoriedad criptográfica | Cumple | `Str::random`, UUID y tokens generados por Laravel. |

## V7. Errores y logs

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 7.1.1 Sin trazas ni depuración en producción | Cumple | `.env.example` con `APP_DEBUG=false`; configuración documentada. |
| 7.1.2 Logs sin secretos ni PII completa | Parcial | Guardrails y redacción; conviene revisar cada canal nuevo. |
| 7.4.1 Mensajes de error genéricos en autenticación | Cumple | Login responde «correo o contraseña incorrectos». |
| 7.2.1 Logs con contexto suficiente | Cumple | `audit_logs`, `chatbot_traces`, `integration_deliveries`. |

## V8. Protección de datos

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 8.1.1 Datos sensibles fuera de caché | Parcial | `ResponseCache` solo cachea respuestas públicas; revisar nuevas claves. |
| 8.2.1 Sin datos sensibles en almacenamiento del cliente | Cumple | No se guardan tokens ni PII en `localStorage`; el widget usa sesión. |
| 8.3.1 Datos sensibles en peticiones | Parcial | Se envían solo los campos necesarios; el correo y el LLM reciben texto del usuario. |

## V9. Comunicación

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 9.1.1 TLS en todas las conexiones | Parcial | Documentado para producción; la app no fuerza HTTPS. |
| 9.2.1 Certificado de servidor válido | No aplica | Responsabilidad del alojamiento. |

## V11. Lógica de negocio

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 11.1.1 Flujos en orden y sin saltos | Cumple | Estados de postulación con `Rule::in`, verificación de ONG y moderación. |
| 11.1.2 Anti-automatización en flujos sensibles | Cumple | Throttle en login, asistente y API; confirmación de escrituras. |

## V13. API y servicios web

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 13.1.1 Autenticación de API | Cumple | `AuthenticateApiClient` y tokens con scopes. |
| 13.2.1 Validación de entrada en API | Cumple | Controladores API y servicios de herramientas validan argumentos. |
| 13.3.1 Esquema y tipos de respuesta | Parcial | Respuestas consistentes; falta publicar un OpenAPI versionado. |

## V14. Configuración

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| 14.1.1 Pipeline de construcción y análisis | Cumple | `.github/workflows/security.yml`. |
| 14.2.1 Dependencias actualizadas y sin CVEs graves | Cumple | Dependabot, `composer audit` y Trivy. |
| 14.3.1 Sin funcionalidades de depuración en producción | Cumple | `APP_DEBUG=false`, laboratorio apagado por defecto. |
| 14.4.1 Cabeceras de seguridad | Pendiente | Sin CSP, HSTS ni `X-Frame-Options` en la aplicación. |

## Cómo mantenerla

1. Cuando cambie un control, actualiza su fila y cita el archivo que lo prueba.
2. Si una fila deja de cumplirse, abre un issue con etiqueta `security`.
3. No marques «Cumple» sin una prueba automatizada o una ruta verificable.
4. Las filas «Pendiente» son el backlog de seguridad, no una declaración de
   que el sistema sea inseguro.

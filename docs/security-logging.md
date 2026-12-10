# Registro de seguridad en VoluntMatch

VoluntMatch registra eventos útiles para investigar intentos de acceso y cambios de privilegios en un canal separado, en JSON de una línea por evento (JSON Lines). Esta capacidad forma parte de una práctica de defensa y observabilidad; registrar eventos no equivale a detectar ataques automáticamente ni sustituye alertas o revisión humana.

## Eventos

| Evento | Cuándo se registra | Contexto adicional |
| --- | --- | --- |
| `login_failed` | Credenciales incorrectas, cuenta suspendida o cuenta demo deshabilitada | `reason` |
| `access_denied` | Una petición HTTP termina con respuesta 403 | `status` |
| `rate_limited` | Una petición HTTP termina con respuesta 429 | `status` |
| `role_changed` | Un administrador cambia el rol de otra cuenta y la transacción termina correctamente | `target_user_id`, `old_role`, `new_role` |

Los campos comunes son `event`, `ip`, `method`, `route` (nombre de ruta, si existe) y `actor_user_id` (si está autenticado). El canal no incluye contraseñas, correos, tokens, cuerpos ni cadenas de consulta. Los intentos de login rechazados por validación no generan `login_failed`, y las operaciones directas sobre la base de datos no generan `role_changed`. Un cambio de rol sin cambio efectivo tampoco genera el evento.

## Almacenamiento y uso

El canal `security` escribe en `storage/logs/security-AAAA-MM-DD.log` y conserva hasta 14 archivos diarios mediante rotación. Cada línea puede procesarse con herramientas compatibles con JSON o enviarse a una plataforma de observabilidad. Los archivos reales están excluidos de Git: no publiques registros reales en el portafolio. Las IP y los identificadores siguen siendo datos potencialmente personales; limita el acceso y define la retención según tu entorno. La IP depende de la configuración de proxies confiables: configúrala para la infraestructura real y evita confiar en cabeceras reenviadas de clientes directos.

Ejemplos ficticios simplificados del contexto y formato de Monolog (fechas, IP e identificadores inventados):

```jsonl
{"message":"login_failed","context":{"event":"login_failed","ip":"192.0.2.10","method":"POST","route":"logear","actor_user_id":null,"reason":"invalid_credentials"},"level":200,"level_name":"INFO","channel":"local","datetime":"2026-01-15T12:00:00+00:00","extra":{}}
{"message":"access_denied","context":{"event":"access_denied","ip":"192.0.2.10","method":"GET","route":"dashboard-admin","actor_user_id":42,"status":403},"level":200,"level_name":"INFO","channel":"local","datetime":"2026-01-15T12:01:00+00:00","extra":{}}
{"message":"rate_limited","context":{"event":"rate_limited","ip":"192.0.2.10","method":"POST","route":"logear","actor_user_id":null,"status":429},"level":200,"level_name":"INFO","channel":"local","datetime":"2026-01-15T12:02:00+00:00","extra":{}}
{"message":"role_changed","context":{"event":"role_changed","ip":"192.0.2.20","method":"PATCH","route":"admin.usuarios.rol","actor_user_id":1,"target_user_id":42,"old_role":"voluntario","new_role":"organizacion"},"level":200,"level_name":"INFO","channel":"local","datetime":"2026-01-15T12:03:00+00:00","extra":{}}
```

Para comprobar la funcionalidad en desarrollo, configura la aplicación y una base de datos de pruebas SQLite con `pdo_sqlite`; después ejecuta:

```bash
php artisan test --compact tests/Feature/SecurityLoggingTest.php tests/Feature/LoginThrottleTest.php tests/Feature/AccesoPorRolTest.php
```

## Descripción para CV

> Implementé registros de seguridad estructurados en Laravel para intentos fallidos de autenticación, respuestas 403 y 429 y cambios de rol, con rotación diaria y minimización de datos sensibles. Añadí pruebas de regresión para los eventos y su formato JSON.

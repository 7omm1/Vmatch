# Modelo de amenazas (STRIDE)

Este documento describe qué protege VMatch, quién puede atacarlo y por
dónde entra cada amenaza. Se revisa al cambiar el modelo de datos, los roles,
las integraciones o el asistente. La versión de referencia es el código de
`main`; los endpoints del laboratorio viven en ramas separadas y solo se
habilitan en local.

## 1. Alcance

Dentro del alcance:

- Aplicación web Laravel, paneles de voluntariado, ONG y administración.
- API v1, servidor MCP y tokens Bearer.
- Asistente Vera: prompt, RAG, herramientas locales, MCP remoto e
  integraciones de correo, calendario, CRM, soporte y notificaciones.
- Base de datos, archivos de calendario firmados y registros de actividad.
- Pipeline de CI/CD y dependencias de Composer y GitHub Actions.

Fuera del alcance:

- Infraestructura del proveedor de alojamiento (red, hipervisor, backups).
- Dispositivos y navegadores de los usuarios.
- Proveedores externos (Google, OpenAI, HubSpot, Zendesk, SMTP), aunque sí se
  revisan los datos que se les envían.
- Ataques de denegación de servicio a gran escala.

## 2. Activos

| Activo | Por qué importa | Dónde vive |
| --- | --- | --- |
| Credenciales y sesiones | Permiten suplantar cuentas | `users`, cookies de sesión, `password` hasheado |
| Datos personales | DNI, teléfono, correo, universidad, ciudad | `users`, `postulaciones` |
| Postulaciones y notas internas | Deciden la selección y contienen opiniones | `postulaciones` |
| Fichas de ONG | Reputación y datos de contacto | `organizaciones` |
| Tokens de API y MCP | Acceso programático con scopes y rol | `api_clients` (hash SHA-256) |
| Conversaciones del asistente | Pueden contener PII o datos de cuenta | `chatbot_conversations`, `chatbot_messages` |
| Trazas y auditoría | Permiten investigar incidentes | `chatbot_traces`, `audit_logs`, `integration_deliveries` |
| Secretos de integración | SMTP, webhooks, claves de modelo | variables de entorno |
| Integridad del catálogo | Un cambio no autorizado altera la confianza | `oportunidades`, `organizaciones` |

## 3. Actores y confianza

| Actor | Confianza | Puede |
| --- | --- | --- |
| Visitante | Ninguna | Ver catálogo, ONG, contacto y usar el asistente público |
| Voluntario | Baja, autenticado | Editar su perfil, postular, ver sus postulaciones y notificaciones |
| Organización | Media, autenticada | Gestionar sus oportunidades, candidatos y ficha pública |
| Administración | Alta | Moderar cuentas, ONG, reportes, tickets, configuración y API |
| Cliente API/MCP | Media, token con scopes | Consumir herramientas permitidas para el rol del token |
| Modelo LLM | No confiable | Producir texto y proponer llamadas a herramientas |
| Servidor MCP remoto | No confiable | Devolver herramientas y resultados |
| Proveedor de correo/CRM/webhook | Semi-confiable | Recibir datos autorizados por el servidor |
| Atacante externo | Ninguna | Enviar peticiones, formularios, tokens robados o payloads |

Regla base: el rol y el dueño de un recurso salen de la sesión o del token,
nunca de un campo del cuerpo, de la URL o del texto que escribe el usuario.

## 4. Fronteras de confianza

```text
Navegador / cliente API
        │  HTTPS, cookies, Bearer
        ▼
[1] Router + middleware (auth, role, demo, CSRF, throttle)
        │
        ▼
[2] Controladores y servicios (autorización por recurso)
        │
        ├──► [3] Base de datos (Eloquent, bindings)
        ├──► [4] Asistente: RAG + LLM + herramientas
        │             ├──► [5] Servidores MCP remotos (allowlist)
        │             └──► [6] Correo, calendario, CRM, webhooks (allowlist)
        └──► [7] Archivos de calendario firmados

[8] GitHub Actions ──► repo, dependencias y artefactos
```

Cada flecha es una frontera: todo lo que llega se valida y todo lo que sale se
limita a lo que el servidor decidió.

## 5. Amenazas STRIDE

### 5.1 Suplantación (Spoofing)

| ID | Amenaza | Control actual | Riesgo residual |
| --- | --- | --- | --- |
| S1 | Robo de sesión por XSS o cookie accesible | Blade escapa por defecto, cookies `HttpOnly` y `SameSite=Lax`; `Secure` obligatorio en producción | Medio si falta CSP; el laboratorio demuestra XSS almacenado cuando se usa `{!! !!}` |
| S2 | Fuerza bruta contra login | `throttle:login` 5/min por correo + IP, mensaje genérico, sesión regenerada | Bajo |
| S3 | Token de API robado | Tokens con hash, scopes, rol vigente, cuenta no bloqueada, revocación y último uso/IP | Medio: un token de larga duración comprometido sigue válido hasta revocarlo |
| S4 | Suplantación del rol desde el formulario | El rol lo fija la ruta/controlador; registro ignora `role` | Bajo |
| S5 | Suplantación del modelo o de una herramienta | El rol se resuelve en servidor; `ToolRegistry` y `ToolExecutor` comprueban audiencia; confirmación de un solo uso | Bajo |

### 5.2 Manipulación (Tampering)

| ID | Amenaza | Control actual | Riesgo residual |
| --- | --- | --- | --- |
| T1 | IDOR al leer o modificar una postulación | `OngPanelController::autorizarPostulacion` comprueba la ONG dueña; el laboratorio reproduce el fallo y su corrección | Bajo |
| T2 | Mass assignment de `role`, `blocked_at` o `verificada` | Modelos con `fillable` acotado y validación explícita; el laboratorio demuestra el fallo con `update($request->all())` | Bajo |
| T3 | SQL injection en filtros o búsquedas | Eloquent y bindings; sin SQL concatenado con entrada de usuario | Bajo |
| T4 | XSS almacenado en perfiles, mensajes o notas | Escape de Blade; el contenido del asistente se limpia antes de devolverlo | Medio si se añade HTML sin sanitizar |
| T5 | CSRF en escrituras | Middleware `web`, tokens CSRF en formularios y endpoints de sesión | Bajo |
| T6 | Modificación de una oportunidad ajena | Consultas limitadas por `organizacion_id` de la sesión | Bajo |
| T7 | Alteración de entregas o webhooks | URLs y destinos salen de configuración; el modelo no decide URLs ni tokens | Bajo |
| T8 | Cambio de rol sin revocar tokens | Al cambiar el rol se revocan los tokens asociados | Bajo |

### 5.3 Repudio (Repudiation)

| ID | Amenaza | Control actual | Riesgo residual |
| --- | --- | --- | --- |
| R1 | Un admin niega haber bloqueado o cambiado un rol | `audit_logs` registra actor, acción, objetivo y detalle | Bajo |
| R2 | No poder reconstruir una acción del asistente | `chatbot_traces` y `chatbot_tool_calls` guardan intención, herramientas, flags y latencia; el contenido se puede desactivar | Medio: sin firma o almacenamiento inmutable, un operador con acceso a la base puede alterar la traza |
| R3 | Entregas de integración sin evidencia | `integration_deliveries` guarda canal, estado y metadatos; no guarda el cuerpo completo | Bajo |

### 5.4 Divulgación de información (Information disclosure)

| ID | Amenaza | Control actual | Riesgo residual |
| --- | --- | --- | --- |
| I1 | Un voluntario lee datos de otro | Consultas por `user_id` de sesión; historial y confirmaciones atados al dueño | Bajo |
| I2 | Una ONG lee candidatos de otra | Filtro por `organizacion_id` y autorización por postulación | Bajo |
| I3 | Fuga de PII al LLM o a logs | Guardrails detectan PII, logs redactados, `CHATBOT_STORE_CONTENT=false` en el ejemplo, historial separado | Medio: el proveedor del modelo recibe el texto necesario para responder |
| I4 | Enlaces de calendario públicos | URL firmada temporal; el archivo no se sirve sin firma | Bajo |
| I5 | Errores con trazas o SQL | `APP_DEBUG=false` en el ejemplo y en producción; respuestas JSON controladas | Bajo |
| I6 | Exportaciones CSV con datos de más | Exportaciones solo para admin autenticado; conviene limitar columnas y auditar cada descarga | Medio |

### 5.5 Denegación de servicio (Denial of service)

| ID | Amenaza | Control actual | Riesgo residual |
| --- | --- | --- | --- |
| D1 | Fuerza bruta o bucles contra el asistente | Límite por usuario/IP por minuto y día, límite de tokens e historial | Bajo |
| D2 | Un token consume la cuota de todos | Cuota por cliente API y límite previo por IP | Bajo |
| D3 | Consultas costosas en búsquedas | Validación y límites de longitud; no hay búsquedas sin índice en catálogos grandes | Medio |
| D4 | Subida de archivos o cuerpos enormes | Límites de PHP/servidor y validación de tamaño en formularios; no hay subida de archivos propia | Bajo |

### 5.6 Elevación de privilegios (Elevation of privilege)

| ID | Amenaza | Control actual | Riesgo residual |
| --- | --- | --- | --- |
| E1 | Un voluntario entra a `/admin` | `role:admin` en todas las rutas del panel | Bajo |
| E2 | Una ONG modifica una postulación ajena | Autorización por organización dueña | Bajo |
| E3 | El asistente ejecuta una herramienta no permitida | Matriz por audiencia en dos capas y confirmación de escrituras | Bajo |
| E4 | Un servidor MCP remoto expone herramientas peligrosas | Allowlist por servidor, `read_only` explícito, HTTPS en producción | Medio: depende de la configuración del operador |
| E5 | Mass assignment para convertir la cuenta en admin | Campos permitidos y validación; el laboratorio lo demuestra y lo corrige | Bajo |
| E6 | Escape del contenedor o del runner de CI | Acciones fijadas por versión, permisos mínimos y `GITHUB_TOKEN` de solo lectura | Medio |

## 6. Casos de abuso priorizados

1. **Voluntario → datos de otro voluntario**: cambiar un id en una URL o en el
   historial del asistente. Mitigado por `user_id` de sesión y pruebas de
   aislamiento.
2. **ONG → candidatos de otra ONG**: recorrer ids de postulaciones. Mitigado
   por la comprobación de propiedad; el laboratorio lo cubre con prueba IDOR.
3. **Visitante → administración**: formulario con `role=admin` o
   `blocked_at=null`. Mitigado al fijar el rol en el controlador y validar
   campos; el laboratorio lo cubre con mass assignment.
4. **Atacante → base de datos**: inyectar SQL en filtros públicos. Mitigado
   con bindings; el laboratorio lo cubre con SQLi.
5. **Atacante → sesión de un admin**: XSS almacenado en un comentario o nota.
   Mitigado con escape de salida; el laboratorio lo cubre con XSS.
6. **Token filtrado → cuenta completa**: usar un token de API con scopes
   amplios. Mitigado con scopes, revocación y rol vigente.
7. **Prompt injection → herramienta de escritura**: pedir al asistente que
   envíe correo o cree un ticket. Mitigado con guardrails, matriz de
   herramientas y confirmación de un solo uso.

## 7. Riesgos aceptados

- La demo pública es de solo lectura, pero sus cuentas y contraseñas son
  públicas por diseño. No debe contener datos reales.
- El asistente envía el mensaje necesario al proveedor del modelo. Si se
  activa un proveedor externo, el operador acepta esa transferencia y debe
  revisar su política de retención.
- Sin MFA para administración. Se compensa con contraseñas únicas, throttle y
  revisión de actividad, pero es la siguiente mejora de mayor impacto.
- Las cabeceras CSP/HSTS no están implementadas en la aplicación; se delegan
  al proxy del alojamiento y quedan pendientes en la checklist ASVS.

## 8. Revisión

- Al cambiar roles, permisos, tablas con PII o endpoints de escritura.
- Al añadir un proveedor, servidor MCP o webhook.
- En cada revisión trimestral de dependencias y en cada incidente.
- El modelo se apoya en `docs/security/asvs-checklist.md` y
  `docs/security/owasp-top10.md` para verificar que los controles siguen
  existiendo en código.

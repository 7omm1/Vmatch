# VoluntMatch-Cusco

VoluntMatch-Cusco conecta a estudiantes que quieren hacer voluntariado con organizaciones que buscan ayuda para sus proyectos. Las ONG publican oportunidades y revisan candidaturas. Los voluntarios exploran el catálogo, postulan y siguen sus postulaciones desde su panel.

> Propuesta personal de rediseño de VoluntMatch, desarrollada desde cero. El proyecto original fue un trabajo grupal universitario.

## Funcionalidades

| Área | Qué incluye |
| --- | --- |
| Catálogo público | Oportunidades publicadas, fichas por slug y directorio de ONG verificadas con un mapa de Cusco. |
| Voluntariado | Perfil, habilidades, recomendaciones y seguimiento de postulaciones. |
| Organizaciones | Gestión de oportunidades, candidatos, etapas de selección y notas internas. |
| Administración | Moderación de usuarios y organizaciones, reportes, soporte, anuncios, métricas y registro de actividad. |
| Asistente e integraciones | Vera, un asistente con búsqueda en la documentación del proyecto, herramientas por rol, API y MCP. Las integraciones de correo, calendario, CRM y soporte admiten configuración local o externa. |

Las postulaciones y los flujos de moderación se guardan en la base de datos. Los chats de los paneles muestran conversaciones de ejemplo.

## Capturas

<!-- CAPTURA: portada. Inserta aquí una imagen de la página principal. -->
<!-- CAPTURA: voluntariado. Inserta aquí una imagen del panel de voluntariado. -->
<!-- CAPTURA: ONG. Inserta aquí una imagen del panel de organizaciones. -->
<!-- CAPTURA: administración. Inserta aquí una imagen del panel de administración. -->

## Tecnologías

- Laravel 13, PHP 8.4.1 o posterior y Composer 2.
- Blade, CSS y JavaScript. Los archivos estáticos se sirven desde `public/` sin paso de compilación.
- SQLite para el arranque local. El proyecto admite MySQL mediante variables de entorno.
- PHPUnit para las pruebas y Laravel Pint para el formato de PHP.

## Instalación local

1. Instala PHP con `pdo_sqlite` y `sqlite3` habilitados para usar el flujo SQLite. Instala también Composer 2.
2. Clona el repositorio. Sustituye `URL_DEL_REPOSITORIO` por la URL de clonación que muestra GitHub.

   ```bash
   git clone URL_DEL_REPOSITORIO voluntmatch-cusco
   cd voluntmatch-cusco
   composer install --no-interaction
   cp .env.example .env
   touch database/database.sqlite
   php artisan key:generate --no-interaction
   ```

3. Elige el modo antes de sembrar la base. Para explorar la demo, cambia a `APP_DEMO_MODE=true` en `.env`. Para trabajar con las funciones de edición local, conserva `APP_DEMO_MODE=false` y define `ADMIN_EMAIL` y una contraseña única en `ADMIN_PASSWORD`.
4. Ejecuta las migraciones, siembra los datos e inicia el servidor local.

   ```bash
   php artisan migrate --no-interaction
   php artisan db:seed --no-interaction
   php artisan serve
   ```

5. Abre [http://localhost:8000](http://localhost:8000). Usa las cuentas demo de abajo si habilitaste ese modo.

Para MySQL, crea una base vacía, habilita `pdo_mysql` y configura `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` antes de migrar. Las pruebas automatizadas siguen usando SQLite en memoria.

## Cuentas demo

Con `APP_DEMO_MODE=true`, el sembrado crea datos ficticios y habilita el acceso a los tres paneles. La demo es de solo lectura. El registro, las escrituras, el asistente interactivo y la API están deshabilitados.

| Rol | Correo | Contraseña pública de demo |
| --- | --- | --- |
| Administración | `admin.demo@voluntmatch.test` | `VoluntMatch-Demo-Admin-2026!` |
| Organización | `horizonte@voluntmatch.test` | `VoluntMatch-Demo-ONG-2026!` |
| Voluntariado | `sofia@voluntmatch.test` | `VoluntMatch-Demo-Voluntario-2026!` |

Para alojar la demo, usa una base de datos exclusiva con datos ficticios. Configura `APP_DEMO_MODE=true`, `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` y una `APP_KEY` exclusiva desde el panel del alojamiento. Configura `APP_URL` con el dominio HTTPS y las cookies de sesión con `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true` y `SESSION_SAME_SITE=lax`.

## Estructura del proyecto

| Ruta | Contenido |
| --- | --- |
| `app/Http/` | Controladores web y API, middleware de roles y modo demo. |
| `app/Models/` | Modelos Eloquent y relaciones. |
| `app/Services/` | Asistente, herramientas MCP e integraciones. |
| `config/` y `routes/` | Configuración de Laravel y rutas web y API. |
| `database/` | Migraciones, factories y seeders. |
| `docs/security/` | Modelo de amenazas, checklist ASVS, OWASP Top 10 y write-ups del laboratorio. |
| `resources/views/` y `lang/es/` | Plantillas Blade y mensajes en español. |
| `public/` | Punto de entrada, CSS y JavaScript. |
| `tests/` | Pruebas unitarias y de funcionalidad. |

## Seguridad

- Contraseñas con hash, límite de intentos de inicio de sesión por correo e IP y regeneración de sesión al autenticar.
- Middleware de roles en los paneles y verificación de propiedad al actualizar candidaturas. Los borradores y las oportunidades archivadas quedan fuera del catálogo y de las postulaciones.
- Protección CSRF en los formularios de escritura y validación de los datos recibidos.
- Tokens Bearer almacenados como hash, con scopes y comprobación del rol vigente. Los cambios de rol desde administración revocan los tokens asociados.
- Confirmaciones de un solo uso para las acciones del asistente y enlaces firmados temporales para descargar invitaciones de calendario.
- Secretos mediante variables de entorno y trazas del asistente sin contenido de mensajes con la configuración de ejemplo.

Para comunicar un problema de seguridad, consulta [SECURITY.md](SECURITY.md).

### Caso de estudio de seguridad

El trabajo de seguridad está documentado y versionado en [`docs/security/`](docs/security/README.md):

- [Modelo de amenazas STRIDE](docs/security/threat-model.md) con activos, actores, fronteras y riesgo residual.
- [Checklist OWASP ASVS](docs/security/asvs-checklist.md) nivel 2, con evidencia y deuda explícita.
- [Mapa OWASP Top 10](docs/security/owasp-top10.md) y [pipeline DevSecOps](docs/security/devsecops.md) con Semgrep, gitleaks, Trivy y ZAP.
- [Write-ups del laboratorio](docs/security/writeups/README.md): IDOR, SQL injection, XSS almacenado y mass assignment, con rama vulnerable, explotación, corrección y pruebas de regresión.

Las ramas `security/lab-vulnerable` y `security/lab-fixed` conservan el ciclo completo. El laboratorio solo se habilita en local o en pruebas con `SECURITY_LAB_ENABLED=true`; fuera de ahí responde 404.

## Pruebas

Con las dependencias de desarrollo instaladas y las extensiones de SQLite habilitadas:

```bash
./vendor/bin/phpunit
```

Las pruebas cubren autenticación, roles, acceso no autorizado, modo demo, oportunidades, postulaciones, administración y el asistente.

## Asistente virtual (Vera)

Estas opciones se aplican a instalaciones con `APP_DEMO_MODE=false`.

El sitio incluye un chatbot flotante disponible para visitantes y para las tres cuentas
(voluntario, organizacion y administracion). Responde dudas, busca oportunidades, consulta
datos de la cuenta autenticada y abre casos de soporte. Esta construido en capas para que
cada control de seguridad sea verificable por separado.

| Capa | Implementacion |
| --- | --- |
| **1. System prompt** | `resources/prompts/chatbot/system.md`, versionado en `config/chatbot.php` (`prompt.version`) e interpolado por `PromptBuilder`. Incluye jerarquia de instrucciones, limites y un canario interno que se comprueba en la salida. |
| **2. RAG** | Documentos en `chatbot_knowledge_documents` con audiencias y fragmentos BM25 en `chatbot_knowledge_chunks`. `RagRetriever` filtra por rol, cachea el corpus por version y opcionalmente combina embeddings. Corpus inicial: `ChatbotKnowledgeSeeder`. |
| **3. MCP** | `McpClient` implementa JSON-RPC/SSE (`initialize`, `tools/list`, `tools/call`). `McpManager` solo usa servidores declarados en configuracion y allowlists explicitas. Las herramientas locales (`ToolRegistry`) cubren busqueda, cuenta, ONG y soporte. |
| **4. Accesos** | El rol se toma de la sesion, nunca del mensaje. `ToolRegistry` aplica la matriz por audiencia; `ToolExecutor` vuelve a comprobarla. Las consultas privadas se limitan por `user_id` de sesion, los ids de conversacion son UUID con `owner_key` y las escrituras exigen confirmacion de un solo uso. Limite por minuto/dia y CSRF en todos los endpoints. |
| **5. Guardrails** | `GuardrailService` bloquea prompt injection, jailbreak y solicitudes ilegales; deriva autolesion; detecta PII sin bloquear; redacta logs; elimina HTML/secretos y comprueba el canario en la salida. |
| **6. Cache** | `ResponseCache` solo cachea respuestas publicas de conocimiento (nunca datos de cuenta, herramientas ni confirmaciones). La clave incluye audiencia, versiones de prompt/conocimiento y modelo. El corpus RAG tambien se cachea por version. |
| **7. Router** | `IntentRouter` clasifica saludos, FAQ, soporte, acciones y fuera de alcance con reglas deterministas; opcionalmente usa el modelo pequeno como desempate (`CHATBOT_ROUTER_LLM=true`). El router nunca autoriza herramientas. |
| **8. Observabilidad** | `chatbot_traces` guarda intencion, ruta, modelo, cache, latencia, tokens, fuentes, herramientas y flags de guardrail; `chatbot_tool_calls` registra cada invocacion (incluidas denegadas). Logs estructurados con `request_id` y panel `/admin/asistente`. El texto de la conversacion se guarda aparte para el historial y se puede desactivar con `CHATBOT_STORE_CONTENT=false`. |

### Integraciones del asistente

Además del MCP de entrada (servidores remotos), Vera puede ejecutar acciones reales sobre cinco canales. Cada una deja una fila en `integration_deliveries`, exige confirmación cuando escribe y solo acepta destinos que el servidor autoriza.

| Canal | Driver por defecto | Driver externo | Herramienta |
| --- | --- | --- | --- |
| Correo | `laravel` (usa `MAIL_*`: SMTP, Resend, Postmark…) | — | `enviar_correo` |
| Calendario | `ics` (invitación `.ics` con URL firmada temporal) | `http` (Google Calendar, CalDAV o webhook propio) | `agendar_evento` |
| CRM | `local` (tabla `crm_contacts` y espejo en el panel) | `http` (HubSpot, Pipedrive, Salesforce o webhook) | `registrar_contacto_crm` |
| Mesa de ayuda | `local` (tickets internos con `canal`) | `http` (Zendesk, Freshdesk, GLPI…), sin dejar de crear el ticket local | `crear_ticket_soporte` |
| Notificaciones | `database` (bandeja `/notificaciones`) | `webhook` (Slack, Discord, Teams…) o `both` | `notificar_candidato`, `consultar_mis_notificaciones` |

Reglas de seguridad:

- **Correo con destinatario verificado**: un voluntario solo puede escribir a su propio correo o al de una ONG a la que postuló; una ONG solo a su correo o a estudiantes que se postularon a sus retos; la administración puede escribir a cuentas registradas y a los dominios de `INTEGRATION_MAIL_ALLOWED_DOMAINS`. Hay cuota por hora y por día.
- **Notificaciones con destinatario verificado**: una ONG solo puede avisar a estudiantes que se postularon a sus oportunidades; la administración, a cualquier cuenta registrada. El aviso aparece en la bandeja interna y, si está configurado, se replica al webhook del equipo.
- **Cero URLs del usuario**: los endpoints de CRM, calendario, mesa de ayuda y webhook salen de `config/integrations.php`; el modelo nunca recibe ni decide URLs ni tokens. En producción se exige HTTPS.
- **Datos mínimos en la bitácora**: el cuerpo del correo no se guarda (solo su longitud) y los tokens nunca se persisten en claro.
- **Confirmación de un solo uso** para toda escritura, igual que en el widget web.

### API del asistente

La misma lógica del widget, sin sesión ni CSRF, para que un CRM, una app interna o un agente MCP converse con Vera. Los tokens se emiten en `/admin/integraciones` o con `php artisan api:token`.

```bash
# Emitir un token público (solo datos públicos, sin cuenta)
php artisan api:token "Portal de aliados" --role=public --scopes=assistant:chat

# Emitir un token atado a una cuenta (datos privados de esa cuenta)
php artisan api:token "Backoffice ONG" --role=organizacion \
  --email=ong@voluntmatch.test --scopes=assistant:chat --scopes=assistant:tools --scopes=assistant:confirm --days=90
```

| Método y ruta | Scope | Uso |
| --- | --- | --- |
| `POST /api/v1/assistant/messages` | `assistant:chat` | Envía `message` y `conversation_id` opcional; devuelve respuesta, fuentes, enlaces, sugerencias y confirmaciones pendientes. |
| `POST /api/v1/chat/completions` | `assistant:chat` | Interfaz compatible con OpenAI Chat Completions para enchufar a Vera en clientes que ya hablan ese protocolo (sin streaming). |
| `GET /api/v1/assistant/history` | `assistant:chat` | Historial de la conversación propia. |
| `POST /api/v1/assistant/confirm` | `assistant:confirm` | Canjea un token de confirmación con `decision=accept\|cancel`. |
| `POST /api/v1/assistant/reset` | `assistant:chat` | Cierra el hilo actual. |
| `GET /api/v1/tools` | `assistant:tools` | Catálogo de herramientas autorizadas para el rol del token. |
| `POST /api/v1/tools/{tool}` | `assistant:tools` | Invoca una herramienta con `arguments` (sin pasar por el modelo). |
| `GET\|POST /api/v1/mcp` | `mcp:use` | Servidor MCP (JSON-RPC 2.0 sobre HTTP). |
| `GET /api/v1/health` | — | Estado del servicio (sin datos). |

```bash
curl -X POST http://localhost:8000/api/v1/assistant/messages \
  -H "Authorization: Bearer vm_…" \
  -H "Content-Type: application/json" \
  -d '{"message":"Busca oportunidades de educación"}'
```

Para clientes que esperan el protocolo de OpenAI, el mismo token sirve en `POST /api/v1/chat/completions`:

```bash
curl -X POST http://localhost:8000/api/v1/chat/completions \
  -H "Authorization: Bearer vm_…" \
  -H "Content-Type: application/json" \
  -d '{"model":"vera","messages":[{"role":"user","content":"¿Cómo me registro?"}]}'
```

Cada token queda atado a un rol (`public`, `voluntario`, `organizacion`, `admin`) y, si es privado, a una cuenta concreta. El rol **no** se puede cambiar desde el cuerpo de la petición. Las respuestas de la API usan `Cache-Control: no-store` y la cuota se mide por token.

### Servidor MCP (salida)

`POST /api/v1/mcp` habla MCP Streamable HTTP (JSON-RPC 2.0) con `Authorization: Bearer vm_…` y scope `mcp:use`. Implementa `initialize`, `notifications/initialized`, `ping`, `tools/list` y `tools/call`.

- `tools/list` publica solo herramientas locales (`server: local`) autorizadas para el rol del token.
- `tools/call` devuelve `content` textual, `structuredContent` con el resultado y `isError`.
- Las escrituras responden con `requires_confirmation` y un token; el agente lo canjea llamando a `confirmar_accion`. Ese token es de un solo uso y está atado al cliente que lo generó.
- El servidor es *stateless*: no se guarda sesión; `Mcp-Session-Id` se devuelve en `initialize` y el cliente puede reenviarlo.

Ejemplo de configuración en un cliente MCP:

```json
{
  "mcpServers": {
    "voluntmatch": {
      "url": "https://app.example.com/api/v1/mcp",
      "headers": { "Authorization": "Bearer vm_…" }
    }
  }
}
```

> Para conectar el asistente **hacia** servidores MCP de terceros (Gmail, HubSpot, Google Calendar, Zendesk…) se usa `CHATBOT_MCP_SERVERS` con allowlist por servidor. La API y el servidor MCP de VoluntMatch son la dirección inversa: otros agentes consumen nuestras herramientas.


### Endpoints del asistente

| Ruta | Uso |
| --- | --- |
| `POST /asistente/mensaje` | Envia un mensaje y devuelve respuesta, fuentes, enlaces, sugerencias y confirmaciones pendientes. |
| `GET /asistente/historial` | Historial de la conversacion propia (el UUID se valida contra el dueno). |
| `POST /asistente/confirmar` | Confirma o cancela una accion pendiente con token de un solo uso. |
| `POST /asistente/reiniciar` | Cierra el hilo actual y empieza uno nuevo. |

### Modos de funcionamiento

- **Local**: no necesita API externa. Responde con RAG extractivo y herramientas
  locales. Es el modo de los tests y el respaldo si falta la clave.
- **Proveedor real**: define `CHATBOT_DRIVER` y `CHATBOT_LLM_API_KEY`. Todos los
  drivers hablan el protocolo OpenAI Chat Completions y traen un preset propio.
  El modelo puede consultar las herramientas permitidas mediante function calling.
- **MCP remoto**: define `CHATBOT_MCP_ENABLED=true` y `CHATBOT_MCP_SERVERS` como JSON.
  Cada servidor debe declarar `allowed_tools`, `audiences` y, si aplica, `read_only`.
  Los servidores sin allowlist no exponen ninguna herramienta. Por defecto una
  herramienta remota se considera de escritura y exige confirmacion; marca
  `read_only: true` solo para consultas. En produccion se exige HTTPS.

| Driver | Base URL | Modelo por defecto | Embeddings |
| --- | --- | --- | --- |
| `gemini` | `generativelanguage.googleapis.com/v1beta/openai` | `gemini-flash-lite-latest` | Sí |
| `openai` | `api.openai.com/v1` | `gpt-4.1-mini` | Sí |
| `groq` | `api.groq.com/openai/v1` | `llama-3.3-70b-versatile` | No |
| `deepseek` | `api.deepseek.com/v1` | `deepseek-chat` | No |
| `openrouter` | `openrouter.ai/api/v1` | `google/gemini-2.5-flash` | No |
| `ollama` | `localhost:11434/v1` | `llama3.1` | Sí |

Google retira modelos con frecuencia: para Gemini conviene usar los alias
`gemini-flash-lite-latest`, `gemini-flash-latest` o `gemini-3.8-flash` en lugar
de versiones cerradas. Si el modelo configurado deja de existir, el asistente
cae al modo local y `chatbot:doctor` muestra el mensaje exacto del proveedor.

`CHATBOT_LLM_API_KEY` también acepta el nombre estándar del proveedor
(`GEMINI_API_KEY`, `OPENAI_API_KEY`, `GROQ_API_KEY`, `DEEPSEEK_API_KEY`,
`OPENROUTER_API_KEY`). El asistente envía al modelo los últimos
`CHATBOT_LLM_HISTORY_LIMIT` mensajes para mantener el hilo. Si el RAG no
encuentra contexto, el modelo puede responder igualmente de forma honesta;
desactívalo con `CHATBOT_LLM_ANSWER_WITHOUT_CONTEXT=false`.

```bash
# Verifica URL, clave, modelo y embeddings antes de publicar:
php artisan chatbot:doctor --embeddings

# Tras editar documentos de conocimiento:
php artisan chatbot:reindex
```

Las variables disponibles estan comentadas en `.env.example`. El asistente se puede apagar
por completo con `CHATBOT_ENABLED=false`.

## Contribuir

Crea una rama para tu cambio, ejecuta la suite y explica en el pull request cómo verificaste el resultado. Para cambios de PHP, ejecuta `./vendor/bin/pint --dirty --format agent`.

## Licencia

El código se distribuye bajo la [licencia MIT](LICENSE).

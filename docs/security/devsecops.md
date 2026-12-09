# Pipeline DevSecOps

El repositorio analiza cada push a `main`, cada pull request y, además, una vez
por semana. El objetivo es que los fallos baratos de detectar no lleguen a
`main` y que los que dependen de configuración queden visibles en code
scanning.

## Herramientas

| Herramienta | Qué busca | Cuándo bloquea | Workflow |
| --- | --- | --- | --- |
| **Semgrep** | Patrones peligrosos en PHP, OWASP Top 10, secretos obvios y reglas propias del proyecto (SAST) | Hallazgos de severidad `ERROR` | `sast` |
| **gitleaks** | Claves, tokens y credenciales en todo el historial de git | Cualquier secreto detectado | `secrets` |
| **Trivy** | CVEs en dependencias, secretos en archivos y mala configuración | CVEs altos o críticos con corrección disponible | `dependencies` |
| **composer audit** | Avisos de seguridad de los paquetes de Composer | Cualquier aviso conocido | `dependencies` |
| **OWASP ZAP baseline** | Cabeceras, cookies, fugas de información y configuraciones web (DAST) | No bloquea todavía: genera informe y artefacto | `dast` |
| **Dependabot** | Actualizaciones de Composer y GitHub Actions | Abre PR semanal, no bloquea | `dependabot.yml` |

Los informes SARIF de Semgrep y Trivy se suben a **Security > Code scanning**
cuando el repositorio lo permite. En pull requests de forks la subida puede
omitirse por permisos; el análisis y el log siguen ejecutándose.

## Reglas propias de Semgrep

Además de los rulesets públicos, `.semgrep/rules.yml` detecta dos patrones que
ya aparecieron en este proyecto: pasar `$request->all()` a `update()`/`fill()`
(mass assignment) y construir un `DB::select()` con interpolación (SQL
injection). Las reglas se ejecutan en todas las ramas y son las que hacen que
`security/lab-vulnerable` falle el análisis mientras `security/lab-fixed`
pasa.


## Por qué ZAP no bloquea

Un baseline de ZAP sobre una aplicación con sesión y formularios produce avisos
que requieren revisión humana: cabeceras que dependen del proxy, formularios de
login y respuestas de error. Se ejecuta como señal temprana, no como puerta.
Cuando el triaje esté estabilizado, se pueden promover reglas concretas con un
archivo de configuración de ZAP y `fail_action: true`.

## Ejecutar lo mismo en local

Con Docker disponible:

```bash
# SAST
docker run --rm -v "$PWD:/src" -w /src semgrep/semgrep:latest \
  semgrep scan --config p/php --config p/owasp-top-ten --config p/secrets

# Dependencias y configuracion
docker run --rm -v "$PWD:/src" aquasec/trivy:latest fs --scanners vuln,secret,misconfig .

# Secretos en el historial
docker run --rm -v "$PWD:/repo" zricethezav/gitleaks:latest \
  detect --source=/repo --redact --verbose

# Avisos de Composer
composer audit
```

Para la DAST, arranca la aplicación y apunta ZAP al puerto local:

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

```bash
docker run --rm --network host -t ghcr.io/zaproxy/zaproxy:stable \
  zap-baseline.py -t http://127.0.0.1:8000
```

## Flujo de triaje

1. **Confirmar**: reproduce el hallazgo en local o en una rama.
2. **Clasificar**: descarta falsos positivos y etiqueta el riesgo real.
3. **Corregir**: añade una prueba que falle antes del cambio y pase después.
4. **Cerrar**: enlaza el aviso de code scanning con el commit que lo corrige.
5. **Aprender**: si el patrón se repite, añade una regla de Semgrep o una
   prueba de regresión.

No se ignoran hallazgos sin una nota que explique por qué y quién lo aceptó.

## Límites conocidos

- No hay análisis de contenedor porque el repositorio no publica una imagen.
  Trivy escanea el árbol de dependencias y la configuración del repositorio.
- La DAST se ejecuta sin sesión, así que no cubre los paneles privados.
- Semgrep no sustituye una revisión manual de autorización; las pruebas de
  roles y propiedad siguen siendo la red principal.
- Las acciones están fijadas por versión mayor; el siguiente paso es fijarlas
  por SHA para reducir el riesgo de suministro.

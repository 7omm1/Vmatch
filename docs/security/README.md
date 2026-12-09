# Caso de estudio de seguridad

VMatch es una aplicación Laravel con tres roles, paneles privados, una API
con tokens, un asistente con herramientas y varias integraciones. Este
directorio reúne el trabajo de seguridad hecho sobre ese sistema: qué se
protege, qué se comprobó, qué falta y cómo se reproducen los fallos del
laboratorio.

## Documentos

| Documento | Qué contiene |
| --- | --- |
| [Modelo de amenazas](threat-model.md) | Activos, actores, fronteras y tabla STRIDE con controles y riesgo residual. |
| [Checklist ASVS](asvs-checklist.md) | OWASP ASVS 4.0.3 nivel 2, requisito por requisito, con evidencia y deuda. |
| [OWASP Top 10](owasp-top10.md) | Mapa de las diez categorías de 2021 con controles y siguientes pasos. |
| [DevSecOps](devsecops.md) | Pipeline de GitHub Actions, herramientas, triaje y límites. |
| [Write-ups](writeups/README.md) | IDOR, SQLi, XSS y mass assignment: explotación, impacto y corrección. |

## Qué demuestra este caso

- **Diseño antes que herramientas**: el modelo STRIDE y la checklist ASVS
  identifican los activos y los límites de confianza antes de elegir controles.
- **Seguridad verificable**: cada control importante tiene una ruta, una prueba
  o un documento que lo respalda. Las filas «Parcial» y «Pendiente» son deuda
  explícita, no marketing.
- **Ciclo completo de un fallo**: una rama introduce el error, una prueba lo
  explota, otra rama lo corrige y la prueba de regresión queda en `main`.
- **Automatización proporcionada**: SAST, secretos, dependencias y DAST están
  en CI; la DAST no bloquea hasta que el triaje esté estabilizado.
- **Defensa en profundidad**: roles, propiedad de recursos, bindings, escape de
  salida, confirmación de escrituras y allowlists de integraciones.

## Ramas del laboratorio

| Rama | Contenido |
| --- | --- |
| `security/lab-vulnerable` | Endpoints con IDOR, SQLi, XSS y mass assignment; pruebas que demuestran la explotación. |
| `security/lab-fixed` | Mismos endpoints con los cuatro controles; pruebas que demuestran el bloqueo. |
| `main` | Versión corregida, documentación y pipeline. |

El laboratorio se activa solo con `SECURITY_LAB_ENABLED=true` y el entorno
`local` o `testing`. El controlador responde 404 en cualquier otro caso.

```bash
git checkout security/lab-vulnerable
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
# anade SECURITY_LAB_ENABLED=true al .env
php artisan serve
```

Abre `http://localhost:8000/lab/seguridad` con una cuenta de ONG.

## Reproducir las pruebas

```bash
git checkout security/lab-vulnerable
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit tests/Feature/SecurityLabTest.php
```

En la rama vulnerable las pruebas de explotación pasan. En `security/lab-fixed`
la misma suite comprueba los `403`, el filtrado y el escape.

## Alcance y ética

- Todo el laboratorio usa datos ficticios y corre en local.
- No se probaron sistemas de terceros ni despliegues ajenos.
- Los write-ups no incluyen credenciales, tokens ni datos personales reales.
- Si encuentras un fallo en el código de `main`, usa el canal privado de
  [SECURITY.md](../../SECURITY.md); no abras un issue con la explotación.

## Estado y siguientes pasos

La deuda principal está en la checklist ASVS: contraseñas de 12 caracteres,
comprobación de contraseñas filtradas, MFA para administración y cabeceras de
seguridad (CSP/HSTS). El resto de controles se revisa con las pruebas de rol,
propiedad, API y asistente que ya forman parte de la suite.

# Write-ups del laboratorio

Cuatro fallos clásicos, reproducidos en una rama vulnerable, explotados con
pruebas automatizadas y corregidos en una rama de trabajo. El código del
laboratorio solo se activa con `SECURITY_LAB_ENABLED=true` y fuera de
producción.

| # | Fallo | CWE | OWASP | Severidad (CVSS 3.1) | Rama vulnerable | Corrección |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | IDOR en postulaciones | CWE-639 | A01 | 6.5 Media | `security/lab-vulnerable` | `security/lab-fixed` |
| 2 | SQL injection en búsqueda | CWE-89 | A03 | 8.1 Alta | `security/lab-vulnerable` | `security/lab-fixed` |
| 3 | XSS almacenado en comentarios | CWE-79 | A03 | 6.1 Media | `security/lab-vulnerable` | `security/lab-fixed` |
| 4 | Mass assignment para escalar a admin | CWE-915 | A01/A04 | 8.8 Alta | `security/lab-vulnerable` | `security/lab-fixed` |

Comparativas en GitHub:

- [Vulnerable vs. corregida](https://github.com/7omm1/Vmatch/compare/security/lab-vulnerable...security/lab-fixed)
- [Main vs. vulnerable](https://github.com/7omm1/Vmatch/compare/main...security/lab-vulnerable)

## Montar el laboratorio

En una copia local, sobre la rama vulnerable:

```bash
git checkout security/lab-vulnerable
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Añade `SECURITY_LAB_ENABLED=true` al `.env` y arranca el servidor:

```bash
php artisan serve
```

Entra con una cuenta de ONG y abre `/lab/seguridad`. Las rutas devuelven 404
si la bandera está apagada o si `APP_ENV` no es `local`/`testing`.

> Todo el laboratorio usa datos ficticios. No lo ejecutes contra un despliegue
> real ni contra datos de personas.

## Por qué estas cuatro

- **IDOR**: el error de autorización más común en paneles con recursos
  numerados. En VMatch, cada postulación pertenece a una ONG.
- **SQLi**: demuestra la diferencia entre concatenar y usar bindings.
- **XSS almacenado**: el fallo aparece al cambiar `{{ }}` por `{!! !!}` en una
  sola línea.
- **Mass assignment**: el modelo ya limita campos, pero `role` es fillable a
  propósito para la administración; pasar el cuerpo entero convierte un
  formulario de perfil en una escalada de privilegios.

Cada write-up incluye el código vulnerable, la petición de explotación, el
impacto, la corrección y la prueba que evita la regresión.

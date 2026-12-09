# 2. SQL injection en la búsqueda

**CWE-89 · OWASP A03 Injection · CVSS 3.1: 8.1 (Alta)**

## Contexto

El buscador del laboratorio filtra oportunidades publicadas por título. La
versión vulnerable construye el `LIKE` concatenando el parámetro `q` dentro de
la consulta SQL.

## Código vulnerable

`app/Http/Controllers/Lab/SecurityLabController.php` en
`security/lab-vulnerable`:

```php
$termino = (string) $request->query('q', '');

$filas = DB::select(
    "SELECT id, titulo, causa FROM oportunidades
     WHERE titulo LIKE '%{$termino}%' AND estado = 'publicada'"
);
```

`DB::select` prepara la consulta, pero aquí no hay ningún binding: el texto del
usuario ya forma parte de la sentencia antes de prepararla.

## Explotación

```http
GET /lab/seguridad/buscar?q=%27%20OR%201%3D1%20-- HTTP/1.1
```

El parámetro decodificado es `' OR 1=1 --`. La consulta resultante queda así:

```sql
SELECT id, titulo, causa FROM oportunidades
WHERE titulo LIKE '%' OR 1=1 --%' AND estado = 'publicada'
```

`--` comenta el resto de la línea, así que el filtro de estado desaparece y se
devuelven todas las oportunidades, publicadas o no. La prueba
`test_sqli_permite_saltarse_el_filtro_de_titulo` espera dos resultados para una
base con dos filas.

Con una base MySQL y permisos suficientes, el mismo patrón permite `UNION
SELECT` para leer otras tablas. En SQLite el impacto está limitado por el
driver, pero el fallo de diseño es el mismo.

## Impacto

- Saltarse filtros de negocio (borradores, archivadas, visibilidad por rol).
- Leer tablas distintas a la consultada mediante `UNION`.
- En configuraciones con permisos amplios, modificar o borrar datos.
- La entrada no necesita sesión en un buscador público, así que sería
  explotable por cualquiera.

## Causa raíz

Se trató la entrada como texto de confianza dentro del lenguaje SQL. La
validación de longitud no corrige esto: la solución es separar código de
datos.

## Corrección

En `security/lab-fixed` se usa Eloquent con un binding:

```php
$filas = Oportunidad::publicadas()
    ->where('titulo', 'like', "%{$termino}%")
    ->get(['id', 'titulo', 'causa']);
```

El valor viaja como parámetro y el driver lo escapa. Si hiciera falta SQL
crudo, la forma correcta sería `DB::select('… LIKE ?', ["%{$termino}%"])`,
nunca la interpolación.

## Prueba de regresión

```php
$this->actingAs(User::factory()->create())
    ->getJson('/lab/seguridad/buscar?q='.urlencode("' OR 1=1 --"))
    ->assertOk()
    ->assertJsonCount(0, 'resultados');
```

La búsqueda legítima sigue funcionando porque el cambio solo afecta a cómo se
pasa el valor.

## Lecciones

- Un `LIKE` también es una consulta: el comodín se añade alrededor del binding,
  no dentro de la sentencia.
- `DB::raw` y `whereRaw` con interpolación son señales de alarma en revisión.
- Semgrep (`p/php`, `p/owasp-top-ten`) detecta este patrón en CI.

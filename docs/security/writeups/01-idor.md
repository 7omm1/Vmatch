# 1. IDOR en postulaciones

**CWE-639 · OWASP A01 Broken Access Control · CVSS 3.1: 6.5 (Media)**

## Contexto

Una postulación relaciona a un voluntario con una oportunidad de una ONG y
guarda una nota interna que el voluntario no debe ver. La pantalla real de la
ONG (`PATCH /panel-ong/candidatos/{postulacion}`) ya comprueba que la
postulación pertenezca a la organización de la sesión. El laboratorio añade una
lectura con el mismo id, pero sin esa comprobación.

## Código vulnerable

`app/Http/Controllers/Lab/SecurityLabController.php` en
`security/lab-vulnerable`:

```php
public function verPostulacion(Postulacion $postulacion): JsonResponse
{
    $postulacion->load(['user', 'oportunidad']);

    return response()->json([
        'nota_interna' => $postulacion->nota_interna,
        'voluntario' => $postulacion->user?->only(['id', 'name', 'email', 'dni', 'phone']),
        'oportunidad' => $postulacion->oportunidad?->only(['id', 'titulo', 'organizacion_id']),
    ]);
}
```

El route model binding resuelve el id, pero nadie pregunta si el usuario
autenticado es el dueño del recurso.

## Explotación

Con una cuenta de ONG cualquiera, se recorren los ids:

```http
GET /lab/seguridad/postulaciones/1 HTTP/1.1
Cookie: laravel_session=…
```

La respuesta incluye el correo, DNI, teléfono y la nota interna de otra ONG:

```json
{
  "id": 1,
  "nota_interna": "Dato interno de la ONG.",
  "voluntario": { "email": "sofia@example.test", "dni": "12345678" },
  "oportunidad": { "organizacion_id": 3 }
}
```

La prueba que lo demuestra es
`test_idor_permite_leer_la_postulacion_de_otra_ong` en
`tests/Feature/SecurityLabTest.php` (rama vulnerable).

## Impacto

- Lectura de datos personales de voluntarios que no postularon a la ONG
  atacante.
- Exposición de notas internas y del estado de la selección.
- Base para un ataque más amplio: el listado de ids secuenciales permite
  enumerar todo el sistema.

## Causa raíz

Se confundió **autenticación** con **autorización**. Estar autenticado como
ONG no implica poder ver cualquier postulación; falta la comprobación de
propiedad sobre el recurso.

## Corrección

En `security/lab-fixed` se comprueba la organización dueña antes de responder:

```php
public function verPostulacion(Request $request, Postulacion $postulacion): JsonResponse
{
    $organizacion = $request->user()->organizacion;

    abort_unless(
        $organizacion !== null
        && $postulacion->oportunidad?->organizacion_id === $organizacion->id,
        403,
    );

    // …
}
```

La misma idea se aplica en el panel real con
`OngPanelController::autorizarPostulacion`, que ya existía. No se creó un
permiso nuevo: se reutilizó la comprobación que el resto del panel usa.

## Prueba de regresión

```php
$this->actingAs($intrusa)
    ->getJson("/lab/seguridad/postulaciones/{$postulacion->id}")
    ->assertForbidden();
```

Y una segunda prueba confirma que la ONG dueña sigue viendo su postulación:
`test_la_ong_duena_sigue_viendo_su_postulacion`.

## Lecciones

- Todo recurso con id debe resolver el dueño en el servidor, no en la vista.
- La autorización va en el controlador o en una policy reutilizable, cerca de
  la consulta.
- Los ids secuenciales no son un control de acceso; el slug tampoco. La
  comprobación de propiedad es obligatoria.

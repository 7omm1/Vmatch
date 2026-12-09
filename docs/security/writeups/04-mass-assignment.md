# 4. Mass assignment para escalar a administrador

**CWE-915 · OWASP A01/A04 · CVSS 3.1: 8.8 (Alta)**

## Contexto

El perfil del laboratorio permite actualizar el nombre y los datos de contacto
del usuario autenticado. La versión vulnerable pasa el cuerpo completo de la
petición al modelo. El modelo `User` declara `role` como fillable porque la
administración y el registro lo necesitan, de modo que un campo extra en el
formulario cambia el rol.

## Código vulnerable

`app/Http/Controllers/Lab/SecurityLabController.php` en
`security/lab-vulnerable`:

```php
public function actualizarPerfil(Request $request): JsonResponse
{
    $user = $request->user();
    $user->update($request->all());

    return response()->json([
        'ok' => true,
        'usuario' => $user->only(['id', 'name', 'email', 'role']),
    ]);
}
```

El atributo `role` está en `#[Fillable([...])]` de `app/Models/User.php`:

```php
#[Fillable([
    'name', 'email', 'password', 'role',
    // …
])]
```

## Explotación

```http
POST /lab/seguridad/perfil HTTP/1.1
Content-Type: application/json
Cookie: laravel_session=…

{ "name": "Cuenta comprometida", "role": "admin" }
```

Respuesta:

```json
{ "ok": true, "usuario": { "name": "Cuenta comprometida", "role": "admin" } }
```

Desde la siguiente petición, el usuario entra a `/admin`. La prueba
`test_mass_assignment_permite_escalar_a_admin` lo comprueba contra la base de
datos, no solo contra la respuesta.

El mismo patrón permitiría otros campos sensibles si fueran fillable:
`blocked_at`, `email_verified_at` o cualquier bandera de verificación.

## Impacto

- Escalada de privilegios de voluntario a administrador.
- Acceso a moderación, configuración, exportaciones y tokens de API.
- Persistencia: el cambio queda en la cuenta, no solo en la sesión.
- Es un fallo de diseño además de un fallo de validación: el formulario no
  debía poder tocar el rol.

## Causa raíz

`$request->all()` convierte cualquier campo enviado en una posible asignación.
El `fillable` del modelo es una lista global pensada para varios flujos; no es
un contrato por endpoint. La administración necesita cambiar `role`, el perfil
no.

## Corrección

En `security/lab-fixed` se declara exactamente qué campos acepta el formulario:

```php
$datos = $request->validate([
    'name' => ['required', 'string', 'max:255'],
    'phone' => ['nullable', 'string', 'regex:/^9\d{8}$/'],
    'city' => ['nullable', 'string', 'max:100'],
]);

$user = $request->user();
$user->fill($datos)->save();
```

`role` no está en la lista, así que se ignora aunque llegue en el cuerpo. La
prueba comprueba que la respuesta y la base siguen mostrando `voluntario`.

## Defensa en profundidad

1. **Contrato por endpoint**: validar solo los campos del formulario.
2. **Fillable mínimo**: revisar si `role` debe seguir siendo fillable o si el
   cambio de rol merece un método explícito (`cambiarRol`) con auditoría.
3. **Prueba de regresión**: la suite del laboratorio y `RegistroTest` ya
   verifican que el rol del formulario de registro se ignora.
4. **Auditoría**: `audit_logs` registra los cambios de rol hechos por admin; un
   cambio de rol por otra vía sería una señal de alerta.

## Lecciones

- `fillable` no es autorización. Es una lista de asignación masiva, no un
  contrato de negocio.
- Prefiere `$request->validate([...])` y `fill($datos)` a `update($request->all())`.
- Los campos de privilegio (`role`, `verified`, `blocked_at`, `owner_id`) deben
  cambiarse en acciones explícitas, auditadas y con su propia autorización.

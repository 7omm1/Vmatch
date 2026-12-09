<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Models\Oportunidad;
use App\Models\Postulacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Laboratorio de seguridad: version corregida.
 *
 * Las mismas acciones de la rama vulnerable aplican aqui el control que
 * falta: propiedad del recurso, consultas parametrizadas, escape de salida
 * y una lista blanca de campos.
 */
class SecurityLabController extends Controller
{
    public function __construct()
    {
        abort_unless(
            config('security_lab.enabled') && app()->environment(['local', 'testing']),
            404,
        );
    }

    public function index()
    {
        return view('lab.index');
    }

    /** La ONG solo ve postulaciones de sus propias oportunidades. */
    public function verPostulacion(Request $request, Postulacion $postulacion): JsonResponse
    {
        $organizacion = $request->user()->organizacion;

        abort_unless(
            $organizacion !== null
            && $postulacion->oportunidad?->organizacion_id === $organizacion->id,
            403,
        );

        $postulacion->load(['user', 'oportunidad']);

        return response()->json([
            'id' => $postulacion->id,
            'estado' => $postulacion->estado,
            'nota_interna' => $postulacion->nota_interna,
            'voluntario' => $postulacion->user?->only(['id', 'name', 'email', 'dni', 'phone']),
            'oportunidad' => $postulacion->oportunidad?->only(['id', 'titulo', 'organizacion_id']),
        ]);
    }

    /** El valor viaja como binding, nunca dentro del texto de la consulta. */
    public function buscar(Request $request): JsonResponse
    {
        $termino = (string) $request->query('q', '');

        $filas = Oportunidad::publicadas()
            ->where('titulo', 'like', "%{$termino}%")
            ->get(['id', 'titulo', 'causa']);

        return response()->json([
            'termino' => $termino,
            'resultados' => $filas,
        ]);
    }

    public function comentarios(Request $request)
    {
        return view('lab.comentarios', [
            'comentarios' => $request->session()->get('lab_comentarios', []),
        ]);
    }

    public function guardarComentario(Request $request)
    {
        $request->validate([
            'texto' => ['required', 'string', 'max:500'],
        ]);

        $comentarios = $request->session()->get('lab_comentarios', []);
        $comentarios[] = [
            'autor' => $request->user()->name,
            'texto' => $request->input('texto'),
        ];

        $request->session()->put('lab_comentarios', $comentarios);

        return redirect()->route('lab.comentarios');
    }

    /** Solo se actualizan los campos del perfil que el formulario declara. */
    public function actualizarPerfil(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^9\d{8}$/'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $user->fill($datos)->save();

        return response()->json([
            'ok' => true,
            'usuario' => $user->only(['id', 'name', 'email', 'role']),
        ]);
    }
}

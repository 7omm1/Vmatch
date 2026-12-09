<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Models\Postulacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Laboratorio de seguridad: version vulnerable.
 *
 * Cada accion reproduce un fallo comun de forma deliberada. El codigo vive
 * solo en la rama security/lab-vulnerable y las rutas se desactivan fuera
 * de local/testing.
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

    /** IDOR: devuelve la postulacion que pida el cliente, sin mirar de quien es. */
    public function verPostulacion(Postulacion $postulacion): JsonResponse
    {
        $postulacion->load(['user', 'oportunidad']);

        return response()->json([
            'id' => $postulacion->id,
            'estado' => $postulacion->estado,
            'nota_interna' => $postulacion->nota_interna,
            'voluntario' => $postulacion->user?->only(['id', 'name', 'email', 'dni', 'phone']),
            'oportunidad' => $postulacion->oportunidad?->only(['id', 'titulo', 'organizacion_id']),
        ]);
    }

    /** SQLi: el parametro se concatena en la consulta. */
    public function buscar(Request $request): JsonResponse
    {
        $termino = (string) $request->query('q', '');

        $filas = DB::select(
            "SELECT id, titulo, causa FROM oportunidades WHERE titulo LIKE '%{$termino}%' AND estado = 'publicada'"
        );

        return response()->json([
            'termino' => $termino,
            'resultados' => $filas,
        ]);
    }

    /** XSS: los comentarios se guardan y se imprimen sin escapar. */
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

    /** Mass assignment: el cuerpo de la peticion se pasa entero al modelo. */
    public function actualizarPerfil(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->all());

        return response()->json([
            'ok' => true,
            'usuario' => $user->only(['id', 'name', 'email', 'role']),
        ]);
    }
}

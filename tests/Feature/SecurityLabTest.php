<?php

namespace Tests\Feature;

use App\Models\Oportunidad;
use App\Models\Organizacion;
use App\Models\Postulacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pruebas de explotacion del laboratorio. En esta rama esperan que el fallo
 * funcione; en la rama corregida las mismas pruebas comprueban el bloqueo.
 */
class SecurityLabTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['security_lab.enabled' => true]);
    }

    public function test_idor_permite_leer_la_postulacion_de_otra_ong(): void
    {
        $voluntario = User::factory()->create([
            'role' => 'voluntario',
            'dni' => '12345678',
            'phone' => '987654321',
        ]);

        $duena = User::factory()->create(['role' => 'organizacion']);
        $organizacion = Organizacion::factory()->create(['user_id' => $duena->id]);

        $intrusa = User::factory()->create(['role' => 'organizacion']);
        Organizacion::factory()->create(['user_id' => $intrusa->id]);

        $oportunidad = Oportunidad::factory()->create(['organizacion_id' => $organizacion->id]);
        $postulacion = Postulacion::create([
            'user_id' => $voluntario->id,
            'oportunidad_id' => $oportunidad->id,
            'estado' => 'en revision',
            'nota_interna' => 'Dato interno de la ONG.',
        ]);

        $this->actingAs($intrusa)
            ->getJson("/lab/seguridad/postulaciones/{$postulacion->id}")
            ->assertOk()
            ->assertJsonPath('voluntario.email', $voluntario->email)
            ->assertJsonPath('nota_interna', 'Dato interno de la ONG.');
    }

    public function test_sqli_permite_saltarse_el_filtro_de_titulo(): void
    {
        Oportunidad::factory()->create(['titulo' => 'Taller de huertos']);
        Oportunidad::factory()->create(['titulo' => 'Apoyo escolar']);

        $this->actingAs(User::factory()->create())
            ->getJson('/lab/seguridad/buscar?q='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertJsonCount(2, 'resultados');
    }

    public function test_xss_almacenado_se_ejecuta_al_renderizar_el_comentario(): void
    {
        $user = User::factory()->create();
        $payload = '<script>alert("xss")</script>';

        $this->actingAs($user)
            ->post(route('lab.comentarios.store'), ['texto' => $payload])
            ->assertRedirect(route('lab.comentarios'));

        $this->actingAs($user)
            ->get(route('lab.comentarios'))
            ->assertOk()
            ->assertSee($payload, false);
    }

    public function test_mass_assignment_permite_escalar_a_admin(): void
    {
        $user = User::factory()->create(['role' => 'voluntario']);

        $this->actingAs($user)
            ->postJson(route('lab.perfil'), [
                'name' => 'Cuenta comprometida',
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('usuario.role', 'admin');

        $this->assertSame('admin', $user->fresh()->role);
    }

    public function test_las_rutas_responden_404_si_el_laboratorio_esta_apagado(): void
    {
        config(['security_lab.enabled' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('lab.index'))
            ->assertNotFound();
    }
}

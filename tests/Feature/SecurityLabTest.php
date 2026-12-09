<?php

namespace Tests\Feature;

use App\Models\Oportunidad;
use App\Models\Organizacion;
use App\Models\Postulacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pruebas de regresion del laboratorio. Cada una reproduce el ataque de la
 * rama vulnerable y comprueba que la version corregida lo bloquea.
 */
class SecurityLabTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['security_lab.enabled' => true]);
    }

    public function test_idor_bloquea_la_postulacion_de_otra_ong(): void
    {
        $voluntario = User::factory()->create(['role' => 'voluntario']);
        $duena = User::factory()->create(['role' => 'organizacion']);
        $organizacion = Organizacion::factory()->create(['user_id' => $duena->id]);
        $intrusa = User::factory()->create(['role' => 'organizacion']);
        Organizacion::factory()->create(['user_id' => $intrusa->id]);

        $oportunidad = Oportunidad::factory()->create(['organizacion_id' => $organizacion->id]);
        $postulacion = Postulacion::create([
            'user_id' => $voluntario->id,
            'oportunidad_id' => $oportunidad->id,
            'estado' => 'en revision',
        ]);

        $this->actingAs($intrusa)
            ->getJson("/lab/seguridad/postulaciones/{$postulacion->id}")
            ->assertForbidden();
    }

    public function test_la_ong_duena_sigue_viendo_su_postulacion(): void
    {
        $voluntario = User::factory()->create(['role' => 'voluntario']);
        $duena = User::factory()->create(['role' => 'organizacion']);
        $organizacion = Organizacion::factory()->create(['user_id' => $duena->id]);
        $oportunidad = Oportunidad::factory()->create(['organizacion_id' => $organizacion->id]);
        $postulacion = Postulacion::create([
            'user_id' => $voluntario->id,
            'oportunidad_id' => $oportunidad->id,
            'estado' => 'en revision',
        ]);

        $this->actingAs($duena)
            ->getJson("/lab/seguridad/postulaciones/{$postulacion->id}")
            ->assertOk()
            ->assertJsonPath('id', $postulacion->id);
    }

    public function test_sqli_no_permite_saltarse_el_filtro_de_titulo(): void
    {
        Oportunidad::factory()->create(['titulo' => 'Taller de huertos']);
        Oportunidad::factory()->create(['titulo' => 'Apoyo escolar']);

        $this->actingAs(User::factory()->create())
            ->getJson('/lab/seguridad/buscar?q='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertJsonCount(0, 'resultados');
    }

    public function test_xss_se_escapa_al_renderizar_el_comentario(): void
    {
        $user = User::factory()->create();
        $payload = '<script>alert("xss")</script>';

        $this->actingAs($user)
            ->post(route('lab.comentarios.store'), ['texto' => $payload])
            ->assertRedirect(route('lab.comentarios'));

        $this->actingAs($user)
            ->get(route('lab.comentarios'))
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee(e($payload), false);
    }

    public function test_mass_assignment_no_cambia_el_rol(): void
    {
        $user = User::factory()->create(['role' => 'voluntario']);

        $this->actingAs($user)
            ->postJson(route('lab.perfil'), [
                'name' => 'Cuenta segura',
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('usuario.role', 'voluntario');

        $this->assertSame('voluntario', $user->fresh()->role);
    }

    public function test_las_rutas_responden_404_si_el_laboratorio_esta_apagado(): void
    {
        config(['security_lab.enabled' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('lab.index'))
            ->assertNotFound();
    }
}

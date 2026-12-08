<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\Oportunidad;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PublicDemoTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin.demo@voluntmatch.test', 'VoluntMatch-Demo-Admin-2026!', 'dashboard-admin'])]
    #[TestWith(['horizonte@voluntmatch.test', 'VoluntMatch-Demo-ONG-2026!', 'ong.resumen'])]
    #[TestWith(['sofia@voluntmatch.test', 'VoluntMatch-Demo-Voluntario-2026!', 'voluntario.resumen'])]
    public function test_las_cuentas_demo_pueden_iniciar_sesion_y_abrir_su_panel(
        string $email,
        string $password,
        string $panel,
    ): void {
        config(['app.demo_mode' => true]);
        $this->seed();

        $this->post(route('logear'), ['email' => $email, 'password' => $password])
            ->assertRedirect(route('home'));
        $this->get(route($panel))->assertOk();
    }

    public function test_la_demo_rechaza_registros_cambios_administrativos_y_acceso_api(): void
    {
        config(['app.demo_mode' => true]);
        $this->seed(AdminSeeder::class);
        $admin = User::where('email', User::DEMO_ADMIN_EMAIL)->firstOrFail();
        $oportunidad = Oportunidad::factory()->create();

        $this->post(route('registrar-voluntario'))->assertForbidden();
        $this->post(route('registrar-organizacion'))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.oportunidades.destroy', $oportunidad))->assertForbidden();
        $this->postJson(route('api.assistant.messages'), ['message' => 'Hola'])->assertForbidden();

        $this->assertDatabaseHas('oportunidades', ['id' => $oportunidad->id]);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_la_cuenta_admin_demo_queda_inhabilitada_fuera_del_modo_demo(): void
    {
        config(['app.demo_mode' => true]);
        $this->seed(AdminSeeder::class);
        $admin = User::where('email', User::DEMO_ADMIN_EMAIL)->firstOrFail();
        [, $token] = ApiClient::issue('Token de prueba', 'admin', $admin, ['assistant:tools']);

        config(['app.demo_mode' => false]);

        $this->post(route('logear'), [
            'email' => User::DEMO_ADMIN_EMAIL,
            'password' => AdminSeeder::DEMO_PASSWORD,
        ])->assertSessionHas('error');
        $this->assertGuest();
        $this->withToken($token)->getJson(route('api.tools.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('dashboard-admin'))->assertForbidden();
    }
}

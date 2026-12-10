<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class SecurityLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_events_are_written_as_json_without_credentials(): void
    {
        $path = storage_path('logs/security-test-'.getmypid().'.log');
        config(['logging.channels.security' => [
            'driver' => 'single', 'path' => $path, 'formatter' => JsonFormatter::class,
        ]]);
        Log::forgetChannel('security');

        try {
            $this->post('/logear', ['email' => 'persona@example.com', 'password' => 'clave-privada'])->assertRedirect();
            $user = User::factory()->create(['role' => 'voluntario']);
            $this->actingAs($user)->get('/dashboard-admin?token=secreto')->assertForbidden();
            $this->get('/logout');
            for ($i = 0; $i < 5; $i++) {
                $this->post('/logear', ['email' => 'persona@example.com', 'password' => 'clave-privada']);
            }
            $this->post('/logear', ['email' => 'persona@example.com', 'password' => 'clave-privada'])->assertTooManyRequests();

            $contents = file_get_contents($path);
            $entries = array_map(fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), file($path, FILE_IGNORE_NEW_LINES));
            $events = array_column(array_column($entries, 'context'), 'event');
            $this->assertContains('login_failed', $events);
            $this->assertContains('access_denied', $events);
            $this->assertContains('rate_limited', $events);
            $this->assertStringNotContainsString('clave-privada', $contents);
            $this->assertStringNotContainsString('persona@example.com', $contents);
            $this->assertStringNotContainsString('secreto', $contents);
        } finally {
            Log::forgetChannel('security');
            @unlink($path);
        }
    }

    public function test_role_change_is_logged_only_when_the_role_changes(): void
    {
        $logger = \Mockery::mock(LoggerInterface::class);
        Log::shouldReceive('channel')->once()->with('security')->andReturn($logger);
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'voluntario']);
        $logger->shouldReceive('info')->once()->with('role_changed', \Mockery::on(fn (array $context) => $context['actor_user_id'] === $admin->id && $context['target_user_id'] === $user->id && $context['old_role'] === 'voluntario' && $context['new_role'] === 'organizacion'));

        $this->actingAs($admin)->patch("/admin/usuarios/{$user->id}/rol", ['role' => 'organizacion'])->assertRedirect();
        $this->actingAs($admin)->patch("/admin/usuarios/{$user->id}/rol", ['role' => 'organizacion'])->assertRedirect();
    }
}

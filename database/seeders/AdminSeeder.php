<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Crea (o actualiza) la cuenta administradora del ecosistema VoluntMatch.
 *
 * La cuenta pública solo se crea en modo demo. Para la cuenta normal,
 * si ADMIN_PASSWORD está vacía, genera una clave y la muestra por consola.
 */
class AdminSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'VoluntMatch-Demo-Admin-2026!';

    public function run(): void
    {
        if (config('app.demo_mode')) {
            User::updateOrCreate(
                ['email' => User::DEMO_ADMIN_EMAIL],
                ['name' => 'Administración Demo', 'password' => self::DEMO_PASSWORD, 'role' => 'admin'],
            );

            return;
        }

        $email = (string) env('ADMIN_EMAIL', 'admin@voluntmatch.test');
        $password = (string) env('ADMIN_PASSWORD');
        $generada = false;

        if ($password === '') {
            $password = Str::random(20);
            $generada = true;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administración VoluntMatch',
                'password' => $password, // el cast 'hashed' la cifra automaticamente
                'role' => 'admin',
            ],
        );

        $this->command?->info("Cuenta admin lista: {$email}");

        if ($generada) {
            $this->command?->warn("Contraseña generada: {$password} (guárdala ahora, no se volverá a mostrar)");
            $this->command?->comment('Sugerencia: define ADMIN_EMAIL y ADMIN_PASSWORD en tu .env para fijarla.');
        }
    }
}

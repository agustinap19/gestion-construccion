<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Crea el super administrador inicial a partir de variables de entorno.
 *
 *   ADMIN_EMAIL     (obligatoria)
 *   ADMIN_NOMBRE    (opcional)
 *   ADMIN_APELLIDO  (opcional)
 *   ADMIN_PASSWORD  (opcional: si falta, se genera una aleatoria y se muestra una vez)
 *
 * Si el usuario ya existe no se modifica. El usuario debe cambiar la contraseña
 * y configurar su autenticador (TOTP) en el primer inicio de sesión.
 */
class AdministradorInicialSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');

        if (!$email) {
            $this->command?->warn('ADMIN_EMAIL no está definido: no se creó el administrador inicial.');
            return;
        }

        if (DB::table('users')->where('email', $email)->exists()) {
            $this->command?->info("El administrador {$email} ya existe: no se modificó.");
            return;
        }

        $rolId = DB::table('roles')->where('nombre', 'super_admin')->value('id');
        if (!$rolId) {
            throw new \RuntimeException('No existe el rol super_admin: ejecuta primero RolSeeder.');
        }

        $password  = env('ADMIN_PASSWORD') ?: Str::password(16);
        $generada  = !env('ADMIN_PASSWORD');

        DB::table('users')->insert([
            'nombre'                => env('ADMIN_NOMBRE', 'Administrador'),
            'apellido_paterno'      => env('ADMIN_APELLIDO'),
            'email'                 => $email,
            'password'              => Hash::make($password),
            'rol_id'                => $rolId,
            'estado'                => 'activo',
            'es_admin_central'      => true,
            'debe_cambiar_password' => true,
            'totp_activo'           => false,
            'created_at'            => now(),
            'updated_at'            => now(),
        ]);

        $this->command?->info("Administrador inicial creado: {$email}");
        if ($generada) {
            $this->command?->warn("Contraseña temporal (se muestra una sola vez): {$password}");
        }
    }
}

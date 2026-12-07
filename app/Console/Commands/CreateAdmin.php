<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
                            {--name= : Nombre del admin}
                            {--email= : Email del admin}';

    protected $description = 'Crea el primer usuario administrador (sin registro público)';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nombre');
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->secret('Contraseña (mínimo 8 caracteres)');

        if (! is_string($name) || trim($name) === '') {
            $this->error('El nombre es obligatorio.');

            return self::FAILURE;
        }

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('El email no es válido.');

            return self::FAILURE;
        }

        if (! is_string($password) || strlen($password) < 8) {
            $this->error('La contraseña debe tener al menos 8 caracteres.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error("Ya existe un usuario con el email «{$email}».");

            return self::FAILURE;
        }

        // is_admin no es asignable en masa: se fuerza solo desde este comando.
        $admin = new User([
            'name' => trim($name),
            'email' => $email,
            'password' => $password,
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $this->info("Admin creado: {$email}");

        return self::SUCCESS;
    }
}

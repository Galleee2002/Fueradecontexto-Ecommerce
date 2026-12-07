<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
                            {--name= : Nombre del admin}
                            {--email= : Email del admin}
                            {--password= : Contraseña (mínimo 8 caracteres)}';

    protected $description = 'Crea el primer usuario administrador (sin registro público)';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nombre');
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->option('password') ?: $this->secret('Contraseña');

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

        User::query()->create([
            'name' => trim($name),
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
        ]);

        $this->info("Admin creado: {$email}");

        return self::SUCCESS;
    }
}

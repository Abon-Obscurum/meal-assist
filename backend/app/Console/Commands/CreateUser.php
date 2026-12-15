<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateUser extends Command
{
    protected $signature = 'app:create-user {email} {--name=Admin}';

    protected $description = 'Legt einen Nutzer an oder setzt sein Passwort';

    public function handle(): int
    {
        $password = (string) $this->secret('Passwort (mind. 8 Zeichen)');
        if (strlen($password) < 8) {
            $this->error('Passwort zu kurz');

            return self::FAILURE;
        }
        User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'password' => $password],
        );
        $this->info('Gespeichert');

        return self::SUCCESS;
    }
}

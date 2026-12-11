<?php

namespace App\Console\Commands;

use App\Jobs\SendAppointmentEmail;
use Illuminate\Console\Command;

class TestCarnetMail extends Command
{
    protected $signature = 'carnet:mail-test {email}';
    protected $description = 'Envoyer un seul e-mail de test dans la file Laravel';

    public function handle(): int
    {
        $email = trim((string)$this->argument('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Adresse e-mail invalide.');
            return self::FAILURE;
        }
        SendAppointmentEmail::dispatch(
            $email,
            'Test SMTP — Réparali',
            'Configuration des notifications',
            'Ceci est un message de test. Votre application Laravel peut envoyer des notifications lorsque le service de file est actif.',
            'E-mail de test',
            '#00b5a6',
        )->afterCommit();
        $this->info('Message placé dans la file. Le worker Laravel doit être actif pour l’envoyer.');
        return self::SUCCESS;
    }
}

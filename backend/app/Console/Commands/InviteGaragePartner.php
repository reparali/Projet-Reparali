<?php
namespace App\Console\Commands;

use App\Models\Garage;
use App\Services\GarageProvisioner;
use Illuminate\Console\Command;

class InviteGaragePartner extends Command
{
    protected $signature = 'carnet:invite-partner {garage_id} {email?}';
    protected $description = 'Générer un lien temporaire pour activer le portail du garage vérifié';
    public function handle(GarageProvisioner $provisioner): int
    {
        $garage = Garage::find($this->argument('garage_id'));
        if (!$garage || !$garage->active || !$garage->verified_partner) {
            $this->error('Garage inexistant, inactif ou non vérifié.');
            return self::FAILURE;
        }
        $email = $this->argument('email') ?: $garage->email;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Adresse e-mail partenaire manquante ou invalide.');
            return self::FAILURE;
        }
        if (!$this->confirm("Envoyer une invitation pour {$garage->name} à {$email} ?", false)) return self::FAILURE;
        $url = $provisioner->inviteContact($garage, $email, true);
        if (!$url) { $this->error('Impossible de créer le lien.'); return self::FAILURE; }
        $this->warn('LIEN PRIVÉ : à transmettre uniquement au responsable autorisé.');
        $this->line($url);
        $this->info('Lien valable 72 heures, utilisable une fois.');
        return self::SUCCESS;
    }
}

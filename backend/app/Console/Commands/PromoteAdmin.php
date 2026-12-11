<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
class PromoteAdmin extends Command {
    protected $signature='carnet:admin {email}';
    protected $description='Accorder le rôle administrateur après vérification';
    public function handle():int {
        $user=User::where('email',$this->argument('email'))->first();
        if(!$user){$this->error('Compte introuvable, inscrivez-vous depuis l’application.');return self::FAILURE;}
        if(!$this->confirm('Accorder les droits admin à '.$user->email.' ?',false))return self::FAILURE;
        $user->forceFill(['is_admin'=>true])->save();$this->info('Accès /admin accordé.');return self::SUCCESS;
    }
}

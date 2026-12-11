<?php
namespace App\Console\Commands;
use App\Models\Garage;
use App\Models\User;
use Illuminate\Console\Command;
class AssignGarage extends Command {
    protected $signature='carnet:garage-staff {email} {garage_id}';
    protected $description='Associer un compte existant à un garage vérifié';
    public function handle():int {
        $u=User::where('email',$this->argument('email'))->first();
        $g=Garage::find($this->argument('garage_id'));
        if(!$u||!$g||!$g->verified_partner){$this->error('Utilisateur ou garage partenaire introuvable.');return self::FAILURE;}
        if(!$this->confirm('Autoriser '.$u->email.' à gérer les demandes de '.$g->name.' ?',false))return self::FAILURE;
        $u->forceFill(['garage_id'=>$g->id])->save();$this->info('Accès /garage accordé.');return self::SUCCESS;
    }
}

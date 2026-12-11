<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GarageInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class GarageInvitationController extends Controller
{
    private function valid(string $token): GarageInvitation
    {
        return GarageInvitation::query()->where('token_hash',hash('sha256',$token))
            ->whereNull('accepted_at')->where('expires_at','>',now())
            ->whereHas('garage', fn($q) => $q->where('active',true)->where('verified_partner',true))
            ->firstOrFail();
    }
    public function show(string $token)
    {
        $invitation = $this->valid($token);
        return view('partner.invite', compact('invitation','token'));
    }
    public function accept(Request $request, string $token)
    {
        $invitation = $this->valid($token);
        $data = $request->validate([
            'name'=>['required','string','min:2','max:120'],
            'password'=>['required','confirmed',Password::min(12)->letters()->numbers()],
        ]);
        DB::transaction(function () use ($token,$invitation,$data) {
            $locked = GarageInvitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals($locked->token_hash,hash('sha256',$token)) && !$locked->accepted_at && $locked->expires_at->isFuture(), 404);
            abort_unless($locked->garage?->active && $locked->garage?->verified_partner, 403);
            $existing = User::query()->where('email',$locked->email)->lockForUpdate()->first();
            if ($existing) {
                // On ne change jamais le mot de passe d'un compte existant.
                // Lien d'invitation reçu par e-mail = preuve du contrôle de cette adresse.
                abort_if($existing->garage_id && $existing->garage_id !== $locked->garage_id, 409, 'Ce compte appartient déjà à un autre garage.');
                abort(409, 'Un compte existe déjà pour cet e-mail. Connectez-vous et contactez l’administrateur pour associer le garage.');
            }
            User::create([
                'name'=>$data['name'], 'email'=>$locked->email,
                'password'=>$data['password'],
            ])->forceFill(['garage_id'=>$locked->garage_id])->save();
            $locked->update(['accepted_at'=>now()]);
        }, 3);
        return redirect('/garage/login')->with('success', 'Compte activé : connectez-vous à votre espace garage.');
    }
}

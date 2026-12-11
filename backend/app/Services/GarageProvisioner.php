<?php
namespace App\Services;

use App\Models\Garage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class GarageProvisioner
{
    public function seedServices(Garage $garage): void
    {
        if ($garage->services()->exists()) return;
        foreach ([
            ['Diagnostic & contrôle', 'Lecture des défauts, diagnostic et conseils.', 45],
            ['Vidange & entretien', 'Révision et remplacement des consommables.', 90],
            ['Freinage', 'Contrôle, plaquettes et disques.', 90],
            ['Pneumatiques', 'Contrôle, réparation et remplacement.', 60],
            ['Batterie & démarrage', 'Test batterie, alternateur et démarrage.', 45],
            ['Autre intervention', 'Décris ton besoin pour recevoir une réponse personnalisée.', 60],
        ] as $i => [$name, $description, $duration]) {
            $garage->services()->create([
                'name' => $name, 'description' => $description,
                'duration_minutes' => $duration, 'sort_order' => $i * 10,
                'active' => false, // modèles à activer après validation des prestations réellement proposées
            ]);
        }
    }

    /** Retourne le lien secret une seule fois ; stocke uniquement son hash. */
    public function inviteContact(Garage $garage, ?string $email = null, bool $force = false): ?string
    {
        $email = strtolower(trim($email ?: (string) $garage->email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || !$garage->verified_partner || !$garage->active) return null;
        if (!$force && $garage->invitations()->whereNull('accepted_at')->where('expires_at', '>', now())->exists()) return null;
        if ($force) $garage->invitations()->whereNull('accepted_at')->update(['expires_at' => now()]);
        $token = Str::random(64);
        $garage->invitations()->create([
            'email' => $email, 'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(3),
        ]);
        $url = route('partners.invite', ['token' => $token]);
        // En local MAIL_MAILER=log écrit le message dans storage/logs/laravel.log.
        try {
            Mail::raw(
                "Bonjour,\n\nVotre garage « {$garage->name} » a été accepté comme partenaire Réparali.\n".
                "Activez votre accès privé dans les 72 heures : {$url}\n\n".
                "Si vous n'êtes pas concerné, ignorez ce message.\n\nL'équipe Réparali",
                fn ($message) => $message->to($email)->subject('Activation de votre espace garage - Réparali')
            );
        } catch (\Throwable $e) {
            Log::warning('Envoi invitation garage échoué', ['garage_id' => $garage->id, 'reason' => $e->getMessage()]);
        }
        return $url;
    }
}

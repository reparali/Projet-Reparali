<?php

namespace App\Services;

use App\Jobs\SendAppointmentEmail;
use App\Models\Appointment;
use App\Models\GarageEvent;
use App\Models\User;
use Illuminate\Support\Str;

class GarageNotifications
{
    private const LABELS = [
        'pending' => ['En attente', '#f59e0b'],
        'accepted' => ['Rendez-vous confirmé', '#00b5a6'],
        'declined' => ['Demande refusée', '#ef4444'],
        'cancelled' => ['Rendez-vous annulé', '#94a3b8'],
    ];

    public function created(Appointment $appointment): void
    {
        GarageEvent::create([
            'garage_id' => $appointment->garage_id,
            'appointment_id' => $appointment->id,
            'kind' => 'booking_created',
            'label' => 'Nouvelle demande #'.$appointment->id,
        ]);

        $garage = $appointment->garage;
        $details = $this->details($appointment);

        foreach ($this->garageEmails($appointment) as $recipient) {
            $this->enqueue(
                $recipient,
                'Nouvelle demande #'.$appointment->id.' — Réparali',
                'Nouvelle demande pour votre garage',
                "Une demande de rendez-vous vient d'être reçue pour {$garage?->name}.\n\n".$details.
                "\n\nConnectez-vous à l'espace partenaire pour confirmer ou refuser cette demande. Aucun créneau n'est réservé tant qu'il n'est pas accepté.",
                'À traiter', '#f59e0b',
            );
        }

        $customer = $this->customerEmail($appointment);
        if ($customer) {
            $this->enqueue(
                $customer,
                'Demande #'.$appointment->id.' reçue — Réparali',
                'Votre demande a été transmise',
                "Bonjour,\n\nVotre demande de rendez-vous a bien été transmise à {$garage?->name}.\n\n".$details.
                "\n\nLe garage doit encore la confirmer. Vous retrouverez son statut dans l'application Réparali, rubrique Plus > Mes rendez-vous.",
                'En attente', '#f59e0b',
            );
        }
    }

    public function statusChanged(Appointment $appointment): void
    {
        GarageEvent::create([
            'garage_id' => $appointment->garage_id,
            'appointment_id' => $appointment->id,
            'kind' => 'booking_'.$appointment->status,
            'label' => 'Demande #'.$appointment->id.' : '.$appointment->status,
        ]);

        [$statusText, $color] = self::LABELS[$appointment->status] ?? ['Statut mis à jour', '#00b5a6'];
        $garage = $appointment->garage;
        $details = $this->details($appointment);
        $customer = $this->customerEmail($appointment);
        if ($customer) {
            $message = match ($appointment->status) {
                'accepted' => "Votre rendez-vous a été CONFIRMÉ par {$garage?->name}.",
                'declined' => "Votre demande n'a pas pu être acceptée par {$garage?->name}. Vous pouvez contacter le garage ou faire une nouvelle demande.",
                'cancelled' => "Votre rendez-vous chez {$garage?->name} a été annulé.",
                default => "Le statut de votre demande chez {$garage?->name} a changé.",
            };
            $this->enqueue(
                $customer, $statusText.' — Réparali',
                $statusText,
                "Bonjour,\n\n".$message."\n\n".$details.
                "\n\nRetrouvez le statut à jour dans l'application Réparali.",
                $statusText, $color,
            );
        }

        if ($appointment->status === 'cancelled') {
            foreach ($this->garageEmails($appointment) as $recipient) {
                $this->enqueue(
                    $recipient, 'Demande annulée #'.$appointment->id.' — Réparali',
                    'Une demande a été annulée', $details, 'Annulé', '#94a3b8',
                );
            }
        }
    }

    public function reminder(Appointment $appointment): void
    {
        if ($appointment->status !== 'accepted') return;
        $customer = $this->customerEmail($appointment);
        if (!$customer) return;
        $this->enqueue(
            $customer,
            'Rappel : rendez-vous demain — Réparali',
            'Votre rendez-vous approche',
            "Bonjour,\n\nVotre rendez-vous chez {$appointment->garage?->name} est prévu demain.\n\n".
            $this->details($appointment)."\n\nEn cas d'empêchement, contactez le garage.",
            'Demain', '#00b5a6',
        );
    }

    private function details(Appointment $appointment): string
    {
        $appointment->loadMissing(['service', 'garage']);
        $service = $appointment->service?->name ?? 'Intervention à préciser';
        $day = $appointment->requested_day?->format('d/m/Y') ?? 'Date à préciser';
        $time = $appointment->requested_time ? substr((string)$appointment->requested_time, 0, 5) : 'Heure à convenir';
        $client = Str::limit((string)$appointment->client_name, 120);
        return "Référence : #{$appointment->id}\nGarage : {$appointment->garage?->name}\n".
            "Prestation : {$service}\nDate souhaitée : {$day}\nHeure souhaitée : {$time}\nClient : {$client}";
    }

    private function customerEmail(Appointment $appointment): ?string
    {
        // Pour une réservation mobile, l'email du compte authentifié est la référence.
        // Ne pas envoyer à une adresse libre saisie dans client_contact (usurpation possible).
        if ($appointment->user_id) {
            $email = $appointment->user?->email;
            return $this->validEmail($email) ? trim($email) : null;
        }

        // Formulaire Web sans compte : on n'envoie que le résumé de rendez-vous,
        // et uniquement si le contact renseigné est une adresse e-mail valide.
        $contact = trim((string)$appointment->client_contact);
        return $this->validEmail($contact) ? $contact : null;
    }

    private function garageEmails(Appointment $appointment): array
    {
        $garage = $appointment->garage;
        if (!$garage) return [];
        $emails = [$garage->email];
        $members = User::query()->where('garage_id', $garage->id)->get(['email']);
        foreach ($members as $member) $emails[] = $member->email;
        return array_values(array_unique(array_map(
            'strtolower', array_filter(array_map('trim', array_map('strval', $emails)), fn ($s) => $this->validEmail($s))
        )));
    }

    private function validEmail(?string $email): bool
    {
        return is_string($email) && (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    }

    private function enqueue(string $recipient, string $subject, string $headline, string $text, string $badge, string $color): void
    {
        SendAppointmentEmail::dispatch($recipient, $subject, $headline, $text, $badge, $color)->afterCommit();
    }
}

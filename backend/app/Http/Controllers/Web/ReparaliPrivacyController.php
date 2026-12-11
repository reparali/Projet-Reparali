<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ReparaliPrivacyController extends Controller
{
    public function policy()
    {
        return response()->view('reparali.privacy-policy')
            ->header('Cache-Control', 'no-store, private');
    }

    public function center(Request $request)
    {
        $user = $request->user();
        $preferences = DB::table('reparali_privacy_preferences')->where('user_id', $user->id)->first();
        $requests = DB::table('reparali_privacy_requests')
            ->where('user_id', $user->id)->latest()->limit(20)->get();

        return response()->view('reparali.privacy-center', compact('user', 'preferences', 'requests'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function preferences(Request $request)
    {
        // La prospection est distincte du service : jamais cochée par défaut.
        $request->validate(['marketing_opt_in' => 'nullable|boolean']);
        $user = $request->user();
        DB::table('reparali_privacy_preferences')->upsert(
            [['user_id' => $user->id, 'marketing_opt_in' => $request->boolean('marketing_opt_in'),
                'marketing_changed_at' => now(), 'updated_at' => now(), 'created_at' => now()]],
            ['user_id'], ['marketing_opt_in', 'marketing_changed_at', 'updated_at']
        );
        return redirect()->route('reparali.privacy.center')
            ->with('success', 'Tes préférences de communication ont été enregistrées.');
    }

    public function export(Request $request)
    {
        // Une session authentifiée suffit pour un accès courant ; on demande
        // le mot de passe à nouveau pour cet export sensible.
        $validated = $request->validate(['password' => 'required|string']);
        $user = $request->user();
        $key = 'reparali-export-auth:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['password' => 'Trop de tentatives. Réessaie plus tard.']);
        }
        if (!Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect.']);
        }
        RateLimiter::clear($key);

        $vehicles = $user->vehicles()->with(['maintenances', 'reminders'])->get()->map(function ($vehicle) {
            return [
                'vehicule' => $vehicle->only(['id','nickname','brand','model','version','year','fuel',
                    'plate','vin','current_km','purchased_at','created_at','updated_at']),
                'entretiens' => $vehicle->maintenances->map(fn ($m) => $m->only([
                    'id','category','performed_at','km','price','provider','note','document_name',
                    'created_at','updated_at']))->values()->all(),
                'rappels' => $vehicle->reminders->map(fn ($r) => $r->only([
                    'id','label','due_date','due_km','done','created_at','updated_at']))->values()->all(),
            ];
        })->all();

        $appointments = $user->appointments()->with('garage:id,name,city')->get()->map(fn ($a) => [
            'id' => $a->id,
            'garage' => $a->garage?->name,
            'ville' => $a->garage?->city,
            'vehicle_id' => $a->vehicle_id,
            'requested_day' => $a->requested_day,
            'requested_time' => $a->requested_time ?? null,
            'client_name' => $a->client_name,
            'client_contact' => $a->client_contact,
            'message' => $a->message,
            'status' => $a->status,
            'created_at' => $a->created_at,
        ])->all();

        $preferences = DB::table('reparali_privacy_preferences')
            ->where('user_id', $user->id)->first();
        $payload = [
            'fichier' => 'Export des données personnelles Réparali',
            'date_export' => now()->toIso8601String(),
            'compte' => $user->only(['id','name','email','email_verified_at','created_at']),
            'abonnement' => $user->only(['reparali_trial_ends_at','reparali_premium_until',
                'reparali_subscription_status']),
            'vehicules_et_carnets' => $vehicles,
            'demandes_de_rendez_vous' => $appointments,
            'alertes_entretien' => ['enabled'=>(bool)$user->maintenance_emails,'programmes'=>DB::table('reparali_maintenance_plans')->whereIn('vehicle_id',$user->vehicles()->select('id'))->get(['vehicle_id','category','interval_months','interval_km','source','source_kind'])],
            'garages_favoris' => DB::table('reparali_garage_favorites')->where('user_id',$user->id)->get(['garage_key','favorite','personal_note']),
            'preferences' => $preferences ? [
                'marketing_opt_in' => (bool) $preferences->marketing_opt_in,
                'marketing_changed_at' => $preferences->marketing_changed_at,
                'notice_version' => $preferences->notice_version,
            ] : ['marketing_opt_in' => false],
            'precisions' => 'Les fichiers justificatifs ne sont pas inclus dans cet export JSON. '
                . 'Leurs noms sont listés ; demandez une copie des pièces jointes depuis le centre de confidentialité. '
                . 'Les éléments légalement conservés (factures, pièces comptables) peuvent être traités séparément.',
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="reparali-donnees-'.now()->format('Y-m-d').'.json"',
            'Cache-Control' => 'private, no-store, no-cache, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function request(Request $request)
    {
        $validated = $request->validate([
            'request_type' => 'required|in:effacement,acces,rectification,opposition',
            'details' => 'nullable|string|max:2000',
            'password' => 'required|string',
        ]);
        $user = $request->user();
        $key = 'reparali-privacy-auth:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['password' => 'Trop de tentatives. Réessaie plus tard.']);
        }
        if (!Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect.']);
        }
        RateLimiter::clear($key);
        $exists = DB::table('reparali_privacy_requests')
            ->where('user_id', $user->id)
            ->where('request_type', $validated['request_type'])
            ->whereIn('status', ['pending', 'in_progress'])->exists();
        if ($exists) {
            return redirect()->route('reparali.privacy.center')
                ->with('notice', 'Une demande du même type est déjà en cours.');
        }
        DB::table('reparali_privacy_requests')->insert([
            'user_id' => $user->id,
            'request_type' => $validated['request_type'],
            'status' => 'pending',
            'details' => $validated['details'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        // Ne pas supprimer immédiatement : facturation, litiges et données liées
        // à des garages nécessitent une analyse avant effacement/anonymisation.
        return redirect()->route('reparali.privacy.center')
            ->with('success', 'Demande enregistrée. Notre équipe doit l’examiner et te répondre dans les délais applicables.');
    }
}

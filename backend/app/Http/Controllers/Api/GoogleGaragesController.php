<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GoogleGaragesController extends Controller
{
    private function privateAccess(Request $r): bool
    {
        $ip = (string) $r->server('REMOTE_ADDR', '');
        $private = $ip === '::1';
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $a = array_map('intval', explode('.', $ip));
            $private = $a[0] === 10 || $a[0] === 127 || ($a[0] === 192 && $a[1] === 168) || ($a[0] === 172 && $a[1] >= 16 && $a[1] <= 31);
        }
        foreach (['Forwarded','X-Forwarded-For','X-Forwarded-Host','X-Forwarded-Proto','X-Real-IP','CF-Connecting-IP'] as $header) {
            if ($r->headers->has($header)) return false;
        }
        return $private && in_array(strtolower($r->getHost()), [strtolower((string) config('reparali-google.host')), 'localhost', '127.0.0.1'], true);
    }

    private function result(array $body, int $status = 200)
    {
        return response()->json($body, $status)->header('Cache-Control', 'private, no-store');
    }

    // Compteur partagé par les clients du serveur ; indépendant du cache Laravel.
    // Aucun contenu Google ni aucune localisation n'est enregistré.
    private function reserve(): bool
    {
        $limit = max(0, min(90, (int) config('reparali-google.daily_limit', 90)));
        $day = (new \DateTimeImmutable('now', new \DateTimeZone('America/Los_Angeles')))->format('Y-m-d');
        $file = storage_path('app/reparali-google-quota-' . $day . '.txt');
        $fp = @fopen($file, 'c+');
        if (!$fp) return false;
        try {
            if (!flock($fp, LOCK_EX)) return false;
            $raw = stream_get_contents($fp);
            if ($raw === false || ($raw !== '' && !ctype_digit($raw))) return false;
            $count = (int) $raw;
            if ($count >= $limit) return false;
            $next = (string) ($count + 1);
            if (!rewind($fp) || !ftruncate($fp, 0) || fwrite($fp, $next) !== strlen($next) || !fflush($fp)) return false;
            return true;
        } finally { flock($fp, LOCK_UN); fclose($fp); }
    }

    public function search(Request $r)
    {
        if (!$this->privateAccess($r)) return $this->result(['message'=>'Recherche réservée au réseau privé de test.'],403);
        if (!config('reparali-google.enabled') || !config('reparali-google.key')) return $this->result(['message'=>'Recherche Google Maps non activée.'],503);
        if (!$r->isJson()) return $this->result(['message'=>'Requête JSON nécessaire.'],415);
        $d = $r->validate(['commune'=>'nullable|string|max:70','lat'=>'nullable|numeric|between:-22,-20','lon'=>'nullable|numeric|between:54,57','radius'=>'nullable|integer|in:5000,10000,20000']);
        $city = trim((string) ($d['commune'] ?? ''));
        $gps = isset($d['lat'], $d['lon']);
        if (!$gps && ($city === '' || !preg_match("/^[\\p{L}\\p{M} 0-9'’.-]{2,70}$/u", $city))) return $this->result(['message'=>'Indiquez une commune de La Réunion.'],422);
        if (!$this->reserve()) return $this->result(['message'=>'Limite quotidienne atteinte ou compteur indisponible. Réessayez plus tard.'],429);
        $fields = 'places.id,places.displayName,places.formattedAddress,places.rating,places.userRatingCount,places.nationalPhoneNumber,places.googleMapsUri,places.regularOpeningHours,places.attributions';
        $body = $gps ? [
            'includedTypes'=>['car_repair'], 'maxResultCount'=>15, 'languageCode'=>'fr', 'rankPreference'=>'DISTANCE',
            'locationRestriction'=>['circle'=>['center'=>['latitude'=>(float)$d['lat'],'longitude'=>(float)$d['lon']],'radius'=>(float)($d['radius']??10000)]]
        ] : ['textQuery'=>'Garage automobile '.$city.' La Réunion','pageSize'=>15,'languageCode'=>'fr'];
        $url = 'https://places.googleapis.com/v1/places:'.($gps?'searchNearby':'searchText');
        try {
            $response = Http::acceptJson()->withHeaders(['X-Goog-Api-Key'=>(string)config('reparali-google.key'),'X-Goog-FieldMask'=>$fields])->connectTimeout(5)->timeout(15)->post($url,$body);
            if (!$response->successful()) {
                return $this->result(['message'=>$response->status()===429?'Quota Google Maps atteint.':'Google Maps est temporairement indisponible. Les autres garages restent accessibles.'], $response->status()===429?429:502);
            }
            $places = $response->json('places', []);
            if (!is_array($places)) return $this->result(['message'=>'Réponse Google Maps inattendue.'],502);
            return $this->result(['places'=>$places]);
        } catch (\Throwable $e) {
            // Ne jamais renvoyer/journaliser la clé, la requête ou la réponse brute.
            return $this->result(['message'=>'Impossible de joindre Google Maps.'],502);
        }
    }
}

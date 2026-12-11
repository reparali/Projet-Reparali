<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
final class ReparaliVehicleLookup {
 public function lookup(string $plate): array {
  $plate=preg_replace('/[^A-Z0-9]/','',strtoupper($plate));
  if(!preg_match('/^(?:[A-Z]{2}[0-9]{3}[A-Z]{2}|[0-9]{1,4}[A-Z]{1,3}[0-9]{2,3})$/D',$plate)) throw ValidationException::withMessages(['plate'=>'Immatriculation invalide.']);
  if(!config('reparali-vehicles.plate_enabled')||!config('reparali-vehicles.plate_key')) abort(503,'Recherche automatique indisponible. Complétez les informations manuellement.');
  try {$res=Http::acceptJson()->withHeaders(['x-rapidapi-host'=>'api-plaque-immatriculation-siv.p.rapidapi.com','x-rapidapi-key'=>config('reparali-vehicles.plate_key')])->connectTimeout(4)->timeout(12)->get('https://api-plaque-immatriculation-siv.p.rapidapi.com/get-vehicule-info',['immatriculation'=>$plate]);} catch(\Throwable $e){abort(503,'Recherche momentanément indisponible.');}
  if(!$res->successful())abort(503,'Recherche momentanément indisponible.');
  $d=$res->json('data'); if(!is_array($d)||!empty($d['erreur'])||empty($d['marque'])||empty($d['modele'])||strtoupper(trim((string)$d['marque']))==='INCONNU'||strtoupper(trim((string)$d['modele']))==='INCONNU')abort(404,'Véhicule non identifié.');
  $clean=static function($v,$max=120){return is_string($v)&&strtoupper(trim($v))!=='INCONNU'?mb_substr(trim($v),0,$max):'';};
  $date=$clean($d['date1erCir_us']??'',10);if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))$date='';
  $fuel=$clean($d['energieNGC']??'',40);$fuel=match(strtoupper($fuel)){'DIESEL'=>'Diesel','ESSENCE'=>'Essence','ELECTRIQUE','ÉLECTRIQUE'=>'Électrique','GPL'=>'GPL',default=>$fuel};
  return ['brand'=>$clean($d['marque']),'model'=>$clean($d['modele']),'version'=>$clean($d['version']??''),'fuel'=>$fuel,'year'=>$date?(int)substr($date,0,4):null,'first_registered_at'=>$date?:null,'vin'=>$clean($d['vin']??'',17)];
 }
}

<?php
namespace App\Services;
use App\Mail\ReparaliMaintenanceAlert;
use App\Models\Vehicle;
use Illuminate\Support\Facades\{Cache,DB,Mail};
final class ReparaliMaintenanceAlerts {
 public const TITLES=['upcoming'=>'Entretien à anticiper','soon'=>'Entretien à prévoir rapidement','due'=>'Échéance d’entretien atteinte','overdue'=>'Échéance d’entretien dépassée'];
 public static function message(string $stage,string $name,string $vehicle,string $category,?string $date,?int $km,int $current,string $source): array {return ['title'=>self::TITLES[$stage],'name'=>$name,'vehicle'=>$vehicle,'category'=>$category,'date'=>$date,'km'=>$km,'current'=>$current,'source'=>$source,'advice'=>in_array($stage,['due','overdue'],true)?'Prenez rendez-vous dès que possible et suivez les instructions du constructeur.':'Anticipez votre prochain entretien.'];}
 public static function sample(string $stage,string $name): array {return self::message($stage,$name,'Véhicule de démonstration','Vidange',now('Indian/Reunion')->toDateString(),120000,120500,'Exemple fictif pour tester les e-mails');}
 public function run(bool $dry=false): array {
  if(!$dry && in_array(config('mail.default'),['log','array',''],true))throw new \RuntimeException('Transport e-mail non configuré.');
  $stats=['eligible'=>0,'sent'=>0,'failed'=>0];$engine=app(ReparaliMaintenance::class);
  Vehicle::whereHas('user',fn($q)=>$q->whereNotNull('email_verified_at')->where('maintenance_emails',true))->with(['user','reminders'])->chunkById(100,function($vehicles)use(&$stats,$engine,$dry){foreach($vehicles as $v){$items=[];foreach($engine->plans($v) as $p){$items[]=['stage'=>$p['status'],'category'=>$p['category'],'date'=>$p['due_date'],'km'=>$p['due_km'],'source'=>$p['source'],'identity'=>['plan',$p['id'],$p['last_id'],$p['due_date'],$p['due_km']]];}foreach($v->reminders as $r){if($r->done)continue;$date=$r->due_date?->format('Y-m-d');$km=$r->due_km!==null?(int)$r->due_km:null;if(!$date&&$km===null)continue;$items[]=['stage'=>ReparaliMaintenance::status($date,$km,$v->current_km),'category'=>$r->label,'date'=>$date,'km'=>$km,'source'=>'Rappel personnalisé','identity'=>['reminder',$r->id,$date,$km]];}
   foreach($items as $item){if(!isset(self::TITLES[$item['stage']]))continue;$key=hash('sha256',json_encode([$v->id,$item['identity'],$item['stage']]));if(DB::table('reparali_maintenance_alerts')->where('event_key',$key)->whereNotNull('sent_at')->exists())continue;$stats['eligible']++;if($dry)continue;
    $lock=Cache::lock('reparali-alert:'.$key,300);if(!$lock->get())continue;try{if(DB::table('reparali_maintenance_alerts')->where('event_key',$key)->whereNotNull('sent_at')->exists())continue;$fresh=$v->user()->first();if(!$fresh||!$fresh->maintenance_emails||!$fresh->email_verified_at)continue;DB::table('reparali_maintenance_alerts')->updateOrInsert(['event_key'=>$key],['vehicle_id'=>$v->id,'updated_at'=>now()]);Mail::to($fresh->email)->send(new ReparaliMaintenanceAlert(self::message($item['stage'],$fresh->name,$v->nickname,$item['category'],$item['date'],$item['km'],$v->current_km,$item['source'])));DB::table('reparali_maintenance_alerts')->where('event_key',$key)->update(['sent_at'=>now(),'updated_at'=>now()]);$stats['sent']++;}catch(\Throwable $e){$stats['failed']++;}finally{$lock->release();}
   }
  }});return $stats;
 }
}

<?php
namespace App\Services;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Http};
use Illuminate\Validation\ValidationException;
final class ReparaliV7 {
 public static function localRegistration():bool {
  if(config('reparali-v7.local_registration')!==true)return false;
  $r=request(); $remote=(string)$r->server('REMOTE_ADDR',''); $host=strtolower($r->getHost());
  // Direct private connections only. Never trust a client supplied IP or a proxy header.
  $private=false;
  if(filter_var($remote,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)){
   $oct=array_map('intval',explode('.',$remote));
   $private=$oct[0]===10||$oct[0]===127||($oct[0]===192&&$oct[1]===168)||($oct[0]===172&&$oct[1]>=16&&$oct[1]<=31);
  }elseif($remote==='::1'){$private=true;}
  $forwarded=false;foreach(['Forwarded','X-Forwarded-For','X-Forwarded-Host','X-Forwarded-Proto','X-Real-IP','CF-Connecting-IP'] as $header){if($r->headers->has($header)){$forwarded=true;break;}}
  $hosts=[strtolower((string)config('reparali-v7.local_host')),'127.0.0.1','localhost'];
  abort_unless($private&&!$forwarded&&in_array($host,$hosts,true),403,'Les inscriptions de test sont réservées au réseau privé Réparali.');
  return true;
 }
 public static function legal():array {
  $local=self::localRegistration();
  $publisher=trim((string)config('reparali-v7.publisher'));$contact=trim((string)config('reparali-v7.contact'));
  abort_if(!$publisher||!$contact,503,'Les inscriptions sont temporairement indisponibles.');
  $text=strtr(file_get_contents(resource_path('legal/reparali-v7.txt')),['{publisher}'=>$publisher,'{contact}'=>$contact]);
  if($local){$text=str_replace('Le contrôle anti-robot utilise Cloudflare Turnstile ; des informations techniques nécessaires à ce contrôle peuvent être traitées par ce prestataire.','En mode test sur réseau privé, le contrôle anti-robot Cloudflare Turnstile est désactivé. La vérification par code e-mail et les limitations de tentatives restent actives.',$text);}
  $sections=explode("POLITIQUE DE CONFIDENTIALITÉ — INFORMATION DE TEST",$text,2);
  abort_unless(count($sections)===2,503,'Documents indisponibles.');
  return ['version'=>hash('sha256',$text),'text'=>$text,'terms'=>trim($sections[0]),'privacy'=>trim("POLITIQUE DE CONFIDENTIALITÉ — INFORMATION DE TEST".$sections[1]),'captcha_required'=>!$local];
 }
 public static function origin():string {
  $origin=rtrim((string)config('reparali-v7.captcha_origin'),'/');$url=parse_url($origin);
  abort_unless(!empty(config('reparali-v7.site_key'))&&!empty(config('reparali-v7.secret_key'))&&($url['scheme']??'')==='https'&&!empty($url['host'])&&!isset($url['user'])&&!isset($url['pass'])&&!isset($url['query'])&&!isset($url['fragment'])&&empty($url['path']),503,'La vérification de sécurité est temporairement indisponible.');return $origin;
 }
 public static function verifyToken(string $token):void {
  $origin=self::origin();$host=parse_url($origin,PHP_URL_HOST);
  try {$res=Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify',['secret'=>config('reparali-v7.secret_key'),'response'=>$token])->throw()->json();}catch(\Throwable){abort(503,'La vérification de sécurité est temporairement indisponible.');}
  if(($res['success']??false)!==true||($res['action']??'')!=='register'||strcasecmp((string)($res['hostname']??''),(string)$host)!==0)throw ValidationException::withMessages(['captcha'=>'Vérification de sécurité refusée. Réessayez.']);
 }
 public static function start():array {
  $origin=self::origin();DB::table('reparali_v7_captcha')->where('expires_at','<=',now())->delete();$ticket=bin2hex(random_bytes(32));
  DB::table('reparali_v7_captcha')->insert(['ticket_hash'=>hash('sha256',$ticket),'expires_at'=>now()->addMinutes(10),'verified'=>false]);
  return ['ticket'=>$ticket,'url'=>$origin.'/reparali/verification-robot#'.$ticket];
 }
 public static function status(string $ticket):bool {return DB::table('reparali_v7_captcha')->where('ticket_hash',hash('sha256',$ticket))->where('expires_at','>',now())->where('verified',true)->exists();}
 public static function complete(string $ticket,string $token):void {
  $q=DB::table('reparali_v7_captcha')->where('ticket_hash',hash('sha256',$ticket))->where('expires_at','>',now())->where('verified',false);
  abort_unless($q->exists(),422,'Vérification expirée.');self::verifyToken($token);abort_unless($q->update(['verified'=>true])===1,422,'Vérification expirée.');
 }
 public static function validateRegistration(Request $r,bool $mobile):array {
  $local=self::localRegistration();
  $rules=['terms_version'=>'required|string|size:64','terms_accepted'=>'accepted','privacy_read'=>'accepted','maintenance_emails'=>'sometimes|boolean','marketing_opt_in'=>'sometimes|boolean'];
  if(!$local){$rules[$mobile?'captcha_ticket':'cf-turnstile-response']=$mobile?'required|string|size:64':'required|string|max:2048';}
  $v=$r->validate($rules);
  $legal=self::legal();if(!hash_equals($legal['version'],$v['terms_version']))throw ValidationException::withMessages(['terms_accepted'=>'Les conditions ont changé. Relisez-les.']);
  if($local)return $v;
  if($mobile){$q=DB::table('reparali_v7_captcha')->where('ticket_hash',hash('sha256',$v['captcha_ticket']))->where('expires_at','>',now())->where('verified',true);if($q->delete()!==1)throw ValidationException::withMessages(['captcha'=>'Vérification expirée. Recommencez.']);}else self::verifyToken($v['cf-turnstile-response']);
  return $v;
 }
 public static function record(int $id,array $v):void {
  DB::table('reparali_v7_consents')->insert(['user_id'=>$id,'version'=>$v['terms_version'],'accepted_at'=>now(),'privacy_read_at'=>now()]);DB::table('users')->where('id',$id)->update(['maintenance_emails'=>(bool)($v['maintenance_emails']??false)]);DB::table('reparali_privacy_preferences')->insert(['user_id'=>$id,'notice_version'=>'v7-test','notice_presented_at'=>now(),'marketing_opt_in'=>(bool)($v['marketing_opt_in']??false),'marketing_changed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
 }
}

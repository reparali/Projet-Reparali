<?php
namespace App\Services;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class ReparaliMaintenance {
 public const CATEGORIES=['Vidange','Filtre à huile','Filtre à air','Filtre habitacle','Freins','Pneus','Batterie','Courroie de distribution','Liquide de frein','Contrôle technique','Climatisation','Autre'];
 public static function rules(): array {return ['category'=>['required',\Illuminate\Validation\Rule::in(self::CATEGORIES)],'interval_months'=>'nullable|integer|min:1|max:240','interval_km'=>'nullable|integer|min:100|max:500000','catalog_id'=>'nullable|integer|min:1'];}
 public static function signature(Vehicle $v): string {return hash('sha256',json_encode(array_map(fn($x)=>mb_strtolower(trim((string)$x)),[$v->brand,$v->model,$v->version,$v->year,$v->fuel,$v->vin,$v->first_registered_at?->format('Y-m-d')])));}
 public function catalog(Vehicle $v): array {
  if(!$v->brand||!$v->model||!$v->version||!$v->year||!$v->fuel)return [];
  return DB::table('reparali_maintenance_catalog')->where(['brand'=>$v->brand,'model'=>$v->model,'version'=>$v->version,'year'=>$v->year,'fuel'=>$v->fuel])->orderBy('category')->get()->filter(fn($c)=>$c->source&&($c->interval_months||$c->interval_km))->values()->all();
 }
 public function save(Vehicle $v,array $input): void {
  $source='Intervalle personnalisé, à confirmer avec le carnet constructeur';$kind='personal';
  if(!empty($input['catalog_id'])){$match=collect($this->catalog($v))->first(fn($c)=>(int)$c->id===(int)$input['catalog_id']&&$c->category===$input['category']);if(!$match)throw ValidationException::withMessages(['category'=>'Préconisation non disponible pour ce véhicule.']);$input['interval_months']=$match->interval_months;$input['interval_km']=$match->interval_km;$source=$match->source;$kind='catalog';}
  if(empty($input['interval_months'])&&empty($input['interval_km']))throw ValidationException::withMessages(['interval_months'=>'Indiquez une durée ou un kilométrage.']);
  DB::transaction(function()use($v,$input,$source,$kind){$u=\App\Models\User::whereKey($v->user_id)->lockForUpdate()->firstOrFail();$q=DB::table('reparali_maintenance_plans');$exists=$q->where('vehicle_id',$v->id)->where('category',$input['category'])->exists();if(!$exists&&!ReparaliPlan::premium($u)&&DB::table('reparali_maintenance_plans')->whereIn('vehicle_id',$u->vehicles()->select('id'))->count()>=3)abort(403,'Limite de trois programmes d’entretien gratuits atteinte.');DB::table('reparali_maintenance_plans')->updateOrInsert(['vehicle_id'=>$v->id,'category'=>$input['category']],['interval_months'=>$input['interval_months']??null,'interval_km'=>$input['interval_km']??null,'source'=>$source,'source_kind'=>$kind,'vehicle_signature'=>self::signature($v),'updated_at'=>now()]);});
 }
 public function applyCatalog(Vehicle $v):int {
  return DB::transaction(function()use($v){
   $user=\App\Models\User::whereKey($v->user_id)->lockForUpdate()->firstOrFail();
   $v=Vehicle::whereKey($v->id)->where('user_id',$user->id)->firstOrFail();
   $groups=collect($this->catalog($v))->groupBy('category');$added=0;
   foreach($groups as $category=>$rules){
    if($rules->count()!==1 || !in_array($category,self::CATEGORIES,true))continue;
    if(DB::table('reparali_maintenance_plans')->where('vehicle_id',$v->id)->where('category',$category)->exists())continue;
    if(!ReparaliPlan::premium($user)&&DB::table('reparali_maintenance_plans')->whereIn('vehicle_id',$user->vehicles()->select('id'))->count()>=3)break;
    $rule=$rules->first();if(!$rule->source||(!$rule->interval_months&&!$rule->interval_km))continue;
    DB::table('reparali_maintenance_plans')->insert(['vehicle_id'=>$v->id,'category'=>$category,'interval_months'=>$rule->interval_months,'interval_km'=>$rule->interval_km,'source'=>$rule->source,'source_kind'=>'catalog','vehicle_signature'=>self::signature($v),'updated_at'=>now()]);$added++;
   }return $added;
  });
 }
 public function plans(Vehicle $v): array {return DB::table('reparali_maintenance_plans')->where('vehicle_id',$v->id)->orderBy('category')->get()->map(fn($p)=>$this->calculate($v,$p))->all();}
 public function calculate(Vehicle $v,object $p): array {
  $result=(array)$p;unset($result['vehicle_signature']);$result+=['due_date'=>null,'due_km'=>null,'last_date'=>null,'last_km'=>null,'last_id'=>null,'status'=>'unknown'];
  if($p->vehicle_signature!==self::signature($v)){$result['status']='review';return $result;}
  $last=$v->maintenances()->whereRaw('LOWER(TRIM(category)) = ?', [mb_strtolower(trim($p->category))])->whereDate('performed_at','<=',Carbon::today('Indian/Reunion'))->orderByDesc('performed_at')->orderByDesc('id')->first();
  if(!$last)return $result;
  $result['last_id']=$last->id;$result['last_date']=$last->performed_at->format('Y-m-d');$result['last_km']=$last->km;
  if($p->interval_months)$result['due_date']=$last->performed_at->copy()->addMonthsNoOverflow((int)$p->interval_months)->format('Y-m-d');
  if($p->interval_km)$result['due_km']=(int)$last->km+(int)$p->interval_km;
  $result['status']=self::status($result['due_date'],$result['due_km'],(int)$v->current_km);return $result;
 }
 public static function status(?string $date,?int $km,int $current): string {
  $zone=new \DateTimeZone('Indian/Reunion');$today=new \DateTimeImmutable('today',$zone);$days=$date?(int)$today->diff(new \DateTimeImmutable($date,$zone))->format('%r%a'):PHP_INT_MAX;$remaining=$km!==null?$km-$current:PHP_INT_MAX;
  if($days<0||$remaining<0)return 'overdue';if($days===0||$remaining===0)return 'due';if($days<=7||$remaining<=500)return 'soon';if($days<=30||$remaining<=1500)return 'upcoming';return 'ok';
 }
}

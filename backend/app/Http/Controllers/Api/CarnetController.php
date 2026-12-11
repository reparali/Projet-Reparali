<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Vehicle,Maintenance,Reminder,Garage,Appointment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class CarnetController extends Controller {
    private function premiumLimit(bool $allowed): void { abort_unless($allowed, 403, "Limite de l’offre gratuite atteinte. Passe à Premium dans ton espace Réparali."); }
    private function ownVehicle(Request $r,Vehicle $v): Vehicle {abort_unless((int)$v->user_id===(int)$r->user()->id,404);return $v;}
    private function ownMaintenance(Request $r,Maintenance $m): Maintenance {abort_unless((int)$m->vehicle?->user_id===(int)$r->user()->id,404);return $m;}
    private function ownReminder(Request $r,Reminder $m): Reminder {abort_unless((int)$m->vehicle?->user_id===(int)$r->user()->id,404);return $m;}
    private function vehicleRules(): array {return ['plate'=>'nullable|string|max:24','nickname'=>'required|string|max:120','brand'=>'required|string|max:120','model'=>'required|string|max:120','version'=>'nullable|string|max:120','year'=>'nullable|integer|between:1886,2100','fuel'=>'nullable|string|max:40','vin'=>'nullable|string|max:32','current_km'=>'required|integer|min:0|max:9999999','purchased_at'=>'nullable|date','first_registered_at'=>'nullable|date|before_or_equal:today'];}
    public function vehicles(Request $r){return $r->user()->vehicles()->with(['maintenances','reminders'])->latest()->get()->each(function($v){foreach($v->maintenances as $m)$m->makeHidden('document_path');});}
    public function updateReminder(Request $r,Reminder $reminder){$this->ownReminder($r,$reminder);$reminder->update($r->validate(['done'=>'required|boolean']));return $reminder->fresh();}
    public function favorites(Request $r){return \Illuminate\Support\Facades\DB::table('reparali_garage_favorites')->where('user_id',$r->user()->id)->get(['garage_key','favorite','personal_note']);}
    public function setFavorite(Request $r){$v=$r->validate(['garage_key'=>'required|string|max:160','favorite'=>'required|boolean','personal_note'=>'nullable|string|max:2000']);$key=['user_id'=>$r->user()->id,'garage_key'=>$v['garage_key']];$table=\Illuminate\Support\Facades\DB::table('reparali_garage_favorites');if(!$v['favorite']&&empty($v['personal_note']))$table->where($key)->delete();else $table->updateOrInsert($key,['favorite'=>$v['favorite'],'personal_note'=>$v['personal_note']??'']);return ['ok'=>true];}
    public function createVehicle(Request $r){$this->premiumLimit(\App\Services\ReparaliPlan::allowVehicle($r->user()));$v=$r->validate($this->vehicleRules());$vehicle=\Illuminate\Support\Facades\DB::transaction(function()use($r,$v){$vehicle=$r->user()->vehicles()->create($v);app(\App\Services\ReparaliMaintenance::class)->applyCatalog($vehicle);return $vehicle;});return response()->json($vehicle,201);}
    public function updateVehicle(Request $r,Vehicle $vehicle){$this->ownVehicle($r,$vehicle);$vehicle->update($r->validate($this->vehicleRules()));return $vehicle->fresh();}
    public function deleteVehicle(Request $r,Vehicle $vehicle){$this->ownVehicle($r,$vehicle)->delete();return response()->noContent();}
    public function createMaintenance(Request $r,Vehicle $vehicle){$this->ownVehicle($r,$vehicle);$this->premiumLimit(\App\Services\ReparaliPlan::allowMaintenance($r->user()));$v=$r->validate(['category'=>'required|string|max:100','performed_at'=>'required|date|before_or_equal:today','km'=>'required|integer|min:0','price'=>'required|numeric|min:0|max:99999999','provider'=>'nullable|string|max:255','note'=>'nullable|string|max:5000']);$m=$vehicle->maintenances()->create($v);$vehicle->update(['current_km'=>max($vehicle->current_km,$v['km'])]);return response()->json($m,201);}
    public function deleteMaintenance(Request $r,Maintenance $maintenance){$this->ownMaintenance($r,$maintenance);if($maintenance->document_path)Storage::disk('local')->delete($maintenance->document_path);$maintenance->delete();return response()->noContent();}
    public function createReminder(Request $r,Vehicle $vehicle){$this->ownVehicle($r,$vehicle);$this->premiumLimit(\App\Services\ReparaliPlan::allowReminder($r->user()));$v=$r->validate(['label'=>'required|string|max:255','due_date'=>'nullable|date','due_km'=>'nullable|integer|min:0','done'=>'boolean']);if(empty($v['due_date'])&&!isset($v['due_km']))return response()->json(['message'=>'Une date ou un kilométrage est requis.'],422);return response()->json($vehicle->reminders()->create($v),201);}
    public function deleteReminder(Request $r,Reminder $reminder){$this->ownReminder($r,$reminder)->delete();return response()->noContent();}
    public function uploadDocument(Request $r,Maintenance $maintenance){$this->ownMaintenance($r,$maintenance);$this->premiumLimit(\App\Services\ReparaliPlan::premium($r->user()));$r->validate(['file'=>'required|file|mimes:pdf,jpg,jpeg,png|max:10240']);$file=$r->file('file');$path=$file->store('documents/'.$r->user()->id,'local');if($maintenance->document_path)Storage::disk('local')->delete($maintenance->document_path);$maintenance->update(['document_path'=>$path,'document_name'=>$file->getClientOriginalName()]);return ['ok'=>true,'id'=>$maintenance->id];}
    public function downloadDocument(Request $r,Maintenance $maintenance){$this->ownMaintenance($r,$maintenance);abort_unless($maintenance->document_path&&Storage::disk('local')->exists($maintenance->document_path),404);return Storage::disk('local')->download($maintenance->document_path,$maintenance->document_name);}
    public function garages(Request $r){$v=$r->validate(['lat'=>'nullable|numeric|between:-90,90','lon'=>'nullable|numeric|between:-180,180','radius_km'=>'nullable|numeric|between:1,50']);$q=Garage::query()->with(['services'=>fn($services)=>$services->where('active',true)->orderBy('sort_order')])->where('active',true)->where('verified_partner',true);if(isset($v['lat'],$v['lon'])){$lat=(float)$v['lat'];$lon=(float)$v['lon'];$radius=(float)($v['radius_km']??20);$q->whereNotNull('latitude')->whereNotNull('longitude')->select('garages.*')->selectRaw('(6371 * acos(least(1, greatest(-1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))))) as distance_km',[$lat,$lon,$lat])->having('distance_km','<=',$radius)->orderBy('distance_km');}else{$q->orderBy('name');}return $q->limit(100)->get()->map(function($garage) { $garage->setAttribute('public_url',$garage->publicUrl()); return $garage; });}
    public function garageServices(Garage $garage) {abort_unless($garage->active&&$garage->verified_partner,404);return $garage->services()->where('active',true)->orderBy('sort_order')->get();}
    public function appointments(Request $r){return $r->user()->appointments()->with('garage:id,name,city')->latest()->get();}
    public function createAppointment(Request $r){
        $v=$r->validate([
            'garage_id'=>'required|exists:garages,id',
            'vehicle_id'=>'nullable|integer',
            'service_id'=>'nullable|integer',
            'requested_day'=>'required|date|after_or_equal:today|before_or_equal:'.today()->addMonths(6)->toDateString(),
            'requested_time'=>'nullable|date_format:H:i',
            'client_name'=>'required|string|max:120',
            'client_contact'=>'required|string|max:120',
            'message'=>'nullable|string|max:2000',
        ]);
        $garage=Garage::findOrFail($v['garage_id']);
        abort_unless($garage->active&&$garage->verified_partner,422,'Ce garage ne reçoit pas de demandes.');
        if(!empty($v['vehicle_id'])) abort_unless($r->user()->vehicles()->whereKey($v['vehicle_id'])->exists(),404);
        if(!empty($v['service_id'])) abort_unless($garage->services()->whereKey($v['service_id'])->where('active',true)->exists(),422,'Prestation indisponible pour ce garage.');
        $v['source']='mobile'; $v['status']='pending';
        return response()->json($r->user()->appointments()->create($v),201);
    }
    public function partnerAppointments(Request $r){abort_unless($r->user()->garage_id,403);return Appointment::where('garage_id',$r->user()->garage_id)->latest()->get();}
    public function updateAppointment(Request $r,Appointment $appointment){
        abort_unless((int)$r->user()?->garage_id===(int)$appointment->garage_id && $r->user()?->garage?->verified_partner,403);
        $v=$r->validate(['status'=>['required',Rule::in(['accepted','declined'])]]);
        abort_unless($appointment->status==='pending',409);
        if($v['status']==='accepted' && $appointment->requested_time){
            $taken=Appointment::where('garage_id',$appointment->garage_id)->where('status','accepted')
                ->where('requested_day',$appointment->requested_day->format('Y-m-d'))
                ->where('requested_time',$appointment->requested_time)->where('id','!=',$appointment->id)->exists();
            abort_if($taken,409,'Ce créneau a déjà été confirmé.');
        }
        $appointment->update($v+['processed_at'=>now()]);
        return $appointment->fresh();
    }
}

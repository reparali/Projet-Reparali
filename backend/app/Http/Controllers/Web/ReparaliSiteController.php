<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\{Garage,Vehicle,Maintenance,Reminder,Appointment};
use App\Services\ReparaliPlan;
use App\Services\GarageNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ReparaliSiteController extends Controller
{
    private function activeGarages()
    {
        return Garage::query()->where('active',true)->where('verified_partner',true)->orderBy('name');
    }
    private function owner(Request $r, Vehicle $v): void
    {
        abort_unless((int)$v->user_id===(int)$r->user()->id,404);
    }
    private function verified(Request $r): void
    {
        abort_unless((bool)$r->user()?->email_verified_at,403,'Adresse e-mail non vérifiée.');
    }
    public function home()
    {
        $garages=$this->activeGarages()->limit(4)->get();
        return view('reparali.home',['garages'=>$garages,'price'=>config('reparali.premium_price_label','4,99 €')]);
    }
    public function garages(Request $r)
    {
        $q=$this->activeGarages()->with(['services'=>fn($q)=>$q->where('active',true)->orderBy('sort_order')]);
        if($r->filled('ville')) $q->where('city','like','%'.str_replace(['%','_'],['\\%','\\_'],$r->query('ville')).'%');
        return view('reparali.garages',['garages'=>$q->limit(100)->get()]);
    }
    public function dashboard(Request $r, ?string $tab=null)
    {
        if (!$r->user()?->email_verified_at) {
            \Illuminate\Support\Facades\Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            return redirect()->route('reparali.login')->with('notice','Reconnectez-vous pour confirmer votre adresse e-mail.');
        }
        $tab=$tab??'accueil';
        abort_unless(in_array($tab,['accueil','vehicules','entretiens','rappels','reservations','abonnement'],true),404);
        $u=$r->user();
        $vehicles=$u->vehicles()->with(['maintenances','reminders'])->orderByDesc('created_at')->get();
        $appointments=$u->appointments()->with(['garage','vehicle','service'])->latest()->limit(100)->get();
        $allServices=$vehicles->flatMap(fn($v)=>$v->maintenances)->sortByDesc('performed_at');
        $allReminders=$vehicles->flatMap(fn($v)=>$v->reminders)->sortBy('due_date');
        $garages=$this->activeGarages()->with(['services'=>fn($q)=>$q->where('active',true)->orderBy('sort_order')])->limit(100)->get();
        return view('reparali.app',compact('u','tab','vehicles','appointments','allServices','allReminders','garages') + [
            'plan'=>ReparaliPlan::state($u), 'price'=>config('reparali.premium_price_label','4,99 €'),
            'maintenancePlans'=>$tab==='rappels'?$vehicles->mapWithKeys(fn($v)=>[$v->id=>app(\App\Services\ReparaliMaintenance::class)->plans($v)]):[],
            'maintenanceCatalog'=>$tab==='rappels'?$vehicles->mapWithKeys(fn($v)=>[$v->id=>app(\App\Services\ReparaliMaintenance::class)->catalog($v)]):[],
            'stripeReady'=>(bool)(config('reparali.stripe.secret')&&config('reparali.stripe.price_id')),
        ]);
    }
    public function vehicle(Request $r)
    {
        $this->verified($r);
        if(!ReparaliPlan::allowVehicle($r->user())) return back()->withErrors(['plan'=>'Limite gratuite atteinte : passe à Premium pour ajouter un véhicule.']);
        $v=$r->validate(['nickname'=>'required|string|max:120','brand'=>'required|string|max:120',
            'model'=>'required|string|max:120','plate'=>'nullable|string|max:24','year'=>'nullable|integer|between:1886,2100',
            'fuel'=>'nullable|string|max:40','version'=>'nullable|string|max:120','vin'=>'nullable|string|max:17','first_registered_at'=>'nullable|date|before_or_equal:today','current_km'=>'required|integer|min:0|max:9999999']);
        \Illuminate\Support\Facades\DB::transaction(function()use($r,$v){$vehicle=$r->user()->vehicles()->create($v);app(\App\Services\ReparaliMaintenance::class)->applyCatalog($vehicle);$r->user()->increment('sync_version');});
        return redirect()->route('reparali.app',['tab'=>'vehicules'])->with('success','Véhicule ajouté à ton carnet.');
    }
    public function updateVehicle(Request $r, Vehicle $vehicle)
    {
        $this->verified($r);$this->owner($r,$vehicle);
        $v=$r->validate(['nickname'=>'required|string|max:120','brand'=>'required|string|max:120',
            'model'=>'required|string|max:120','plate'=>'nullable|string|max:24',
            'year'=>'nullable|integer|between:1886,2100','fuel'=>'nullable|string|max:40','version'=>'nullable|string|max:120','vin'=>'nullable|string|max:17','first_registered_at'=>'nullable|date|before_or_equal:today',
            'current_km'=>'required|integer|min:0|max:9999999']);
        $vehicle->update($v);$r->user()->increment('sync_version');
        return back()->with('success','Véhicule modifié.');
    }
    public function deleteVehicle(Request $r, Vehicle $vehicle)
    {
        $this->verified($r);$this->owner($r,$vehicle);
        // Une suppression en cascade élimine les entretiens/rappels ; les pièces jointes privées aussi.
        foreach($vehicle->maintenances as $m) if($m->document_path) Storage::disk('local')->delete($m->document_path);
        $vehicle->delete();$r->user()->increment('sync_version');
        return back()->with('success','Véhicule supprimé.');
    }
    public function maintenance(Request $r)
    {
        $this->verified($r);
        if(!ReparaliPlan::allowMaintenance($r->user())) return back()->withErrors(['plan'=>'Limite d’entretiens de l’offre gratuite atteinte.']);
        $v=$r->validate(['vehicle_id'=>'required|integer','category'=>'required|string|max:100',
            'performed_at'=>'required|date|before_or_equal:today','km'=>'required|integer|min:0',
            'price'=>'required|numeric|min:0|max:99999999','provider'=>'nullable|string|max:255','note'=>'nullable|string|max:5000']);
        $car=$r->user()->vehicles()->findOrFail($v['vehicle_id']);
        $car->maintenances()->create($v);
        if($v['km']>$car->current_km) $car->update(['current_km'=>$v['km']]);$r->user()->increment('sync_version');
        return redirect()->route('reparali.app',['tab'=>'entretiens'])->with('success','Entretien enregistré.');
    }
    public function uploadMaintenanceDocument(Request $r,Maintenance $maintenance)
    {
        $this->verified($r);
        abort_unless((int)$maintenance->vehicle?->user_id===(int)$r->user()->id,404);
        $r->validate(['document'=>'required|file|mimes:pdf,jpg,jpeg,png|max:10240']);
        if(!ReparaliPlan::premium($r->user()))return back()->withErrors(['plan'=>'Les justificatifs privés nécessitent Premium ou l’essai gratuit.']);
        $file=$r->file('document');
        $path=$file->store('reparali-documents/'.$r->user()->id,'local');
        if($maintenance->document_path)Storage::disk('local')->delete($maintenance->document_path);
        $maintenance->update(['document_path'=>$path,'document_name'=>$file->getClientOriginalName()]);
        return back()->with('success','Justificatif sauvegardé dans un espace privé.');
    }
    public function downloadMaintenanceDocument(Request $r,Maintenance $maintenance)
    {
        $this->verified($r);
        abort_unless((int)$maintenance->vehicle?->user_id===(int)$r->user()->id,404);
        abort_unless($maintenance->document_path && Storage::disk('local')->exists($maintenance->document_path),404);
        return Storage::disk('local')->download($maintenance->document_path,$maintenance->document_name ?: 'justificatif');
    }
    public function deleteMaintenance(Request $r,Maintenance $maintenance)
    {
        $this->verified($r);
        abort_unless((int)$maintenance->vehicle?->user_id===(int)$r->user()->id,404);
        if($maintenance->document_path) Storage::disk('local')->delete($maintenance->document_path);
        $maintenance->delete();$r->user()->increment('sync_version');
        return back()->with('success','Entretien supprimé.');
    }
    public function reminder(Request $r)
    {
        $this->verified($r);
        if(!ReparaliPlan::allowReminder($r->user()))return back()->withErrors(['plan'=>'Limite de rappels gratuits atteinte.']);
        $v=$r->validate(['vehicle_id'=>'required|integer','label'=>'required|string|max:255',
            'due_date'=>'nullable|date','due_km'=>'nullable|integer|min:0']);
        if(empty($v['due_date']) && !isset($v['due_km']))
            throw ValidationException::withMessages(['due_date'=>'Indique une date ou un kilométrage.']);
        $car=$r->user()->vehicles()->findOrFail($v['vehicle_id']);
        $car->reminders()->create($v);$r->user()->increment('sync_version');
        return redirect()->route('reparali.app',['tab'=>'rappels'])->with('success','Rappel créé.');
    }
    public function toggleReminder(Request $r, Reminder $reminder)
    {
        $this->verified($r);
        abort_unless((int)$reminder->vehicle?->user_id===(int)$r->user()->id,404);
        $reminder->update(['done'=>!$reminder->done]);$r->user()->increment('sync_version');
        return back()->with('success','Statut du rappel modifié.');
    }
    public function deleteReminder(Request $r, Reminder $reminder)
    {
        $this->verified($r);
        abort_unless((int)$reminder->vehicle?->user_id===(int)$r->user()->id,404);
        $reminder->delete();$r->user()->increment('sync_version');
        return back()->with('success','Rappel supprimé.');
    }
    public function book(Request $r)
    {
        $this->verified($r);
        $v=$r->validate(['garage_id'=>'required|integer','vehicle_id'=>'nullable|integer',
            'service_id'=>'nullable|integer','requested_day'=>'required|date|after_or_equal:today|before_or_equal:'.today()->addMonths(6)->toDateString(),
            'requested_time'=>'nullable|date_format:H:i','client_name'=>'required|string|max:120',
            'client_contact'=>'required|string|max:120','message'=>'nullable|string|max:2000']);
        $garage=$this->activeGarages()->findOrFail($v['garage_id']);
        if(!empty($v['vehicle_id']))$r->user()->vehicles()->findOrFail($v['vehicle_id']);
        if(!empty($v['service_id']))$garage->services()->where('active',true)->findOrFail($v['service_id']);
        $appointment=$r->user()->appointments()->create($v+['status'=>'pending','source'=>'web']);
        app(GarageNotifications::class)->created($appointment);
        return redirect()->route('reparali.app',['tab'=>'reservations'])->with('success','Demande envoyée à '.$garage->name.'. Elle reste en attente de confirmation.');
    }
    public function cancelBooking(Request $r,Appointment $appointment)
    {
        $this->verified($r);
        abort_unless((int)$appointment->user_id===(int)$r->user()->id,404);
        abort_unless(in_array($appointment->status,['pending','accepted'],true),409);
        $appointment->update(['status'=>'cancelled']);
        app(GarageNotifications::class)->statusChanged($appointment->fresh());
        return back()->with('success','Demande annulée. Le garage sera informé si ses notifications sont configurées.');
    }
}

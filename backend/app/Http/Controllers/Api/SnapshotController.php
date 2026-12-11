<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class SnapshotController extends Controller {
    public function show(Request $request) {
        $user=$request->user();
        $vehicles=$user->vehicles()->with(['maintenances','reminders'])->orderBy('local_id')->get();
        $export=['version'=>1,'exported_at'=>now()->toIso8601String(),'vehicles'=>[],'services'=>[],'reminders'=>[],'garage_notes'=>[],'appointments'=>[]];
        foreach($vehicles as $vehicle){
            $export['vehicles'][]=[
                'id'=>$vehicle->local_id ?? $vehicle->id,'plate'=>$vehicle->plate,'nickname'=>$vehicle->nickname,'brand'=>$vehicle->brand,
                'model'=>$vehicle->model,'version'=>$vehicle->version,'year'=>$vehicle->year,'fuel'=>$vehicle->fuel,
                'vin'=>$vehicle->vin,'current_km'=>$vehicle->current_km,'purchased_at'=>$vehicle->purchased_at?->format('Y-m-d') ?? ''
            ];
            foreach($vehicle->maintenances as $maintenance){$export['services'][]=[
                'id'=>$maintenance->local_id ?? $maintenance->id,'vehicle_id'=>$vehicle->local_id ?? $vehicle->id,'category'=>$maintenance->category,
                'performed_at'=>$maintenance->performed_at?->format('Y-m-d'),'km'=>$maintenance->km,
                'price'=>(float)$maintenance->price,'provider'=>$maintenance->provider,'note'=>$maintenance->note,
                'document_uri'=>'','document_name'=>''
            ];}
            foreach($vehicle->reminders as $reminder){$export['reminders'][]=[
                'id'=>$reminder->local_id ?? $reminder->id,'vehicle_id'=>$vehicle->local_id ?? $vehicle->id,'label'=>$reminder->label,
                'due_date'=>$reminder->due_date?->format('Y-m-d'),'due_km'=>$reminder->due_km,
                'done'=>$reminder->done?1:0,'notification_id'=>''
            ];}
        }
        return ['sync_version'=>$user->sync_version,'data'=>$export,
            'warning'=>'Documents joints et notes locales de garages non synchronisés.'];
    }
    public function store(Request $request) {
        $validated=$request->validate([
            'expected_version'=>'required|integer|min:0',
            'data'=>'required|array', 'data.version'=>'required|integer|in:1',
            'data.vehicles'=>'present|array|max:100',
            'data.vehicles.*.id'=>'required|integer|min:1|distinct',
            'data.vehicles.*.plate'=>'nullable|string|max:24',
            'data.vehicles.*.nickname'=>'required|string|max:120',
            'data.vehicles.*.brand'=>'required|string|max:120',
            'data.vehicles.*.model'=>'required|string|max:120',
            'data.vehicles.*.version'=>'nullable|string|max:120',
            'data.vehicles.*.year'=>'nullable|integer|between:1886,2100',
            'data.vehicles.*.fuel'=>'nullable|string|max:40',
            'data.vehicles.*.vin'=>'nullable|string|max:32',
            'data.vehicles.*.current_km'=>'required|integer|min:0|max:9999999',
            'data.vehicles.*.purchased_at'=>'nullable|date',
            'data.services'=>'present|array|max:1500',
            'data.services.*.id'=>'required|integer|min:1|distinct',
            'data.services.*.vehicle_id'=>'required|integer|min:1',
            'data.services.*.category'=>'required|string|max:100',
            'data.services.*.performed_at'=>'required|date',
            'data.services.*.km'=>'required|integer|min:0|max:9999999',
            'data.services.*.price'=>'required|numeric|min:0|max:99999999',
            'data.services.*.provider'=>'nullable|string|max:255',
            'data.services.*.note'=>'nullable|string|max:5000',
            'data.reminders'=>'present|array|max:1000',
            'data.reminders.*.id'=>'required|integer|min:1|distinct',
            'data.reminders.*.vehicle_id'=>'required|integer|min:1',
            'data.reminders.*.label'=>'required|string|max:255',
            'data.reminders.*.due_date'=>'nullable|date',
            'data.reminders.*.due_km'=>'nullable|integer|min:0|max:9999999',
            'data.reminders.*.done'=>'nullable|boolean'
        ]);
        // Le snapshot ne peut pas contourner les plafonds Freemium.
        if (!\App\Services\ReparaliPlan::premium($request->user())) {
            $counts=['data.vehicles'=>count($validated['data']['vehicles']),
                'data.services'=>count($validated['data']['services']),
                'data.reminders'=>count($validated['data']['reminders'])];
            $limits=['data.vehicles'=>\App\Services\ReparaliPlan::FREE_VEHICLES,
                'data.services'=>\App\Services\ReparaliPlan::FREE_MAINTENANCES,
                'data.reminders'=>\App\Services\ReparaliPlan::FREE_REMINDERS];
            foreach($counts as $key=>$count) if ($count>$limits[$key])
                throw ValidationException::withMessages([$key=>['Limite gratuite dépassée. Passe à Premium.']]);
        }
        $result=DB::transaction(function() use ($request,$validated){
            $user=\App\Models\User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if((int)$user->sync_version!==(int)$validated['expected_version']) {
                throw ValidationException::withMessages(['expected_version'=>['La sauvegarde cloud a changé. Télécharge-la ou actualise la version avant de remplacer les données.']]);
            }
            // REPARALI_AUTOSAVE_V1 : synchronisation incrémentale.
            // Les ID SQL existants ne sont pas régénérés à chaque mise à jour.
            // Cela préserve les rendez-vous liés aux véhicules et les documents Web.
            $map=[];
            $retainedVehicleIds=[];
            foreach ($validated['data']['vehicles'] as $v) {
                $local=(int)$v['id'];
                $record=$user->vehicles()->where('local_id',$local)->first();
                if (!$record) {
                    // Un véhicule créé sur le Web pouvait avoir local_id=NULL.
                    // Son ID SQL était alors utilisé dans le snapshot téléchargé.
                    $record=$user->vehicles()->whereKey($local)->whereNull('local_id')->first();
                }
                $attrs=[
                    'local_id'=>$local, 'plate'=>$v['plate']??null,
                    'nickname'=>$v['nickname'], 'brand'=>$v['brand'],
                    'model'=>$v['model'], 'version'=>$v['version']??null,
                    'year'=>$v['year']??null, 'fuel'=>$v['fuel']??null,
                    'vin'=>$v['vin']??null, 'current_km'=>$v['current_km'],
                    'purchased_at'=>($v['purchased_at']??null)?:null,
                ];
                if ($record) $record->update($attrs);
                else $record=$user->vehicles()->create($attrs);
                $map[$local]=$record;
                $retainedVehicleIds[]=$record->id;
            }
            $serviceIdsByVehicle=[];
            foreach ($validated['data']['services'] as $s) {
                $vehicle=$map[(int)$s['vehicle_id']]??null;
                if (!$vehicle) throw ValidationException::withMessages([
                    'data.services'=>['Un entretien fait référence à un véhicule inexistant.']
                ]);
                $local=(int)$s['id'];
                $item=$vehicle->maintenances()->where('local_id',$local)->first();
                if (!$item) $item=$vehicle->maintenances()->whereKey($local)->whereNull('local_id')->first();
                $attrs=[
                    'local_id'=>$local, 'category'=>$s['category'],
                    'performed_at'=>$s['performed_at'], 'km'=>$s['km'],
                    'price'=>$s['price'], 'provider'=>$s['provider']??null,
                    'note'=>$s['note']??null,
                    // document_path et document_name sont volontairement conservés
                ];
                if ($item) $item->update($attrs);
                else $item=$vehicle->maintenances()->create($attrs);
                $serviceIdsByVehicle[$vehicle->id][]=$item->id;
            }
            $reminderIdsByVehicle=[];
            foreach ($validated['data']['reminders'] as $r) {
                $vehicle=$map[(int)$r['vehicle_id']]??null;
                if (!$vehicle) throw ValidationException::withMessages([
                    'data.reminders'=>['Un rappel fait référence à un véhicule inexistant.']
                ]);
                $local=(int)$r['id'];
                $item=$vehicle->reminders()->where('local_id',$local)->first();
                if (!$item) $item=$vehicle->reminders()->whereKey($local)->whereNull('local_id')->first();
                $attrs=[
                    'local_id'=>$local, 'label'=>$r['label'],
                    'due_date'=>$r['due_date']??null, 'due_km'=>$r['due_km']??null,
                    'done'=>(bool)($r['done']??false),
                ];
                if ($item) $item->update($attrs);
                else $item=$vehicle->reminders()->create($attrs);
                $reminderIdsByVehicle[$vehicle->id][]=$item->id;
            }
            // Les suppressions explicites de données mobiles sont appliquées.
            // Les entrées Web encore sans local_id sont préservées par sécurité.
            // Ainsi un snapshot ne supprime pas un document Web par erreur.
            foreach ($map as $vehicle) {
                $vehicle->maintenances()->whereNotNull('local_id')
                    ->whereNotIn('id',$serviceIdsByVehicle[$vehicle->id]??[])->delete();
                $vehicle->reminders()->whereNotNull('local_id')
                    ->whereNotIn('id',$reminderIdsByVehicle[$vehicle->id]??[])->delete();
            }
            $user->vehicles()->whereNotNull('local_id')
                ->whereNotIn('id',$retainedVehicleIds)->delete();
            $user->increment('sync_version');
            return ['ok'=>true,'sync_version'=>$user->fresh()->sync_version];
        },3);
        return $result;
    }
}

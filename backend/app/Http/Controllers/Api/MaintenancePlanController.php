<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Services\{ReparaliMaintenance,ReparaliVehicleLookup};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class MaintenancePlanController extends Controller {
 private function guardUser(Request $r): void {abort_unless($r->user()?->email_verified_at,403);}
 private function own(Request $r,Vehicle $v): void {$this->guardUser($r);abort_unless((int)$v->user_id===(int)$r->user()->id,404);}
 public function lookup(Request $r,ReparaliVehicleLookup $lookup){$this->guardUser($r);$data=$r->validate(['plate'=>'required|string|max:24','consent'=>'accepted']);return response()->json($lookup->lookup($data['plate']));}
 public function suggestions(Request $r){$this->guardUser($r);$q=$r->validate(['brand'=>'required|string|max:120','model'=>'nullable|string|max:120']);$rows=DB::table('reparali_maintenance_catalog')->select(['brand','model','version','year','fuel'])->distinct()->where('brand','like',str_replace(['%','_'],['',''],$q['brand']).'%');if(!empty($q['model']))$rows->where('model','like',str_replace(['%','_'],['',''],$q['model']).'%');return $rows->orderBy('brand')->orderBy('model')->limit(20)->get();}
 public function autoApply(Request $r,Vehicle $vehicle,ReparaliMaintenance $s){$this->own($r,$vehicle);return ['added'=>$s->applyCatalog($vehicle),'plans'=>$s->plans($vehicle),'catalog'=>$s->catalog($vehicle)];}
 public function index(Request $r,Vehicle $vehicle,ReparaliMaintenance $s){$this->own($r,$vehicle);return ['plans'=>$s->plans($vehicle),'catalog'=>$s->catalog($vehicle)];}
 public function store(Request $r,Vehicle $vehicle,ReparaliMaintenance $s){$this->own($r,$vehicle);$s->save($vehicle,$r->validate($s::rules()));return $r->expectsJson()?response()->json(['ok'=>true]):back()->with('success','Programme enregistré.');}
 public function destroy(Request $r,Vehicle $vehicle,int $plan){$this->own($r,$vehicle);abort_unless(DB::table('reparali_maintenance_plans')->where('vehicle_id',$vehicle->id)->where('id',$plan)->delete(),404);return $r->expectsJson()?response()->noContent():back()->with('success','Programme supprimé.');}
 public function preferences(Request $r){$this->guardUser($r);$v=$r->validate(['enabled'=>'required|boolean']);DB::table('users')->where('id',$r->user()->id)->update(['maintenance_emails'=>$v['enabled']]);return $r->expectsJson()?response()->json(['enabled'=>(bool)$v['enabled']]):back()->with('success','Préférence enregistrée.');}
 public function preference(Request $r){$this->guardUser($r);return ['enabled'=>(bool)$r->user()->maintenance_emails];}
}

<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ReparaliV7;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ReparaliV7Controller extends Controller {
 public function legal(){return response()->json(ReparaliV7::legal())->header('Cache-Control','no-store');}
 public function start(){return response()->json(ReparaliV7::start())->header('Cache-Control','no-store');}
 public function status(Request $r){$v=$r->validate(['ticket'=>'required|regex:/^[a-f0-9]{64}$/']);return response()->json(['verified'=>ReparaliV7::status($v['ticket'])])->header('Cache-Control','no-store');}
 public function captchaPage(){ReparaliV7::origin();return response()->view('reparali.captcha')->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');}
 public function complete(Request $r){$v=$r->validate(['ticket'=>'required|regex:/^[a-f0-9]{64}$/','cf-turnstile-response'=>'required|string|max:2048']);ReparaliV7::complete($v['ticket'],$v['cf-turnstile-response']);return response()->view('reparali.captcha-done')->header('Cache-Control','no-store');}
 public function assistance(Request $r){$v=$r->validate(['city'=>'required_without:lat|nullable|string|max:120','lat'=>'required_without:city|nullable|required_with:lon|numeric|between:-90,90','lon'=>'required_with:lat|nullable|numeric|between:-180,180']);$q=DB::table('reparali_towing')->select(['id','name','city','phone','lat','lon','hours'])->where('active',true)->where('verified_at','>=',now()->subDays(180));
  if(!empty($v['city']))$q->whereRaw('LOWER(city) = ?',[mb_strtolower(trim($v['city']))]);
  $rows=$q->orderBy('name')->limit(1000)->get();if(isset($v['lat'],$v['lon'])){$rows=$rows->map(function($row)use($v){$a=deg2rad($v['lat']);$b=deg2rad($row->lat);$dl=deg2rad($row->lon-$v['lon']);$h=sin(($a-$b)/2)**2+cos($a)*cos($b)*sin($dl/2)**2;$row->distance_km=round(6371*2*asin(sqrt(max(0,min(1,$h)))),1);return $row;})->filter(fn($row)=>$row->distance_km<=40)->sortBy('distance_km');}return response()->json($rows->take(50)->values())->header('Cache-Control','no-store');}
}

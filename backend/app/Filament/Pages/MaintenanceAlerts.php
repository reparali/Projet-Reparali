<?php
namespace App\Filament\Pages;
use App\Mail\ReparaliMaintenanceAlert;
use App\Services\{ReparaliMaintenance,ReparaliMaintenanceAlerts};
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\{DB,Mail,RateLimiter};
class MaintenanceAlerts extends Page {
 protected string $view='filament.pages.maintenance-alerts';
 protected static ?string $title='Alertes d’entretien';
 protected static ?string $navigationLabel='Alertes & e-mails';
 protected static string|\BackedEnum|null $navigationIcon='heroicon-o-envelope';
 protected static string|\UnitEnum|null $navigationGroup='Administration';
 public string $stage='overdue'; public array $stats=[];
 public array $rule=['brand'=>'','model'=>'','version'=>'','year'=>'','fuel'=>'','category'=>'Vidange','interval_months'=>'','interval_km'=>'','source'=>''];
 public static function canAccess(): bool {return (bool)auth()->user()?->is_admin;}
 public function testEmail(): void {abort_unless(static::canAccess(),403);$this->validate(['stage'=>'required|in:upcoming,soon,due,overdue']);$u=auth()->user();$key='reparali-admin-mail:'.$u->id;if(RateLimiter::tooManyAttempts($key,3)){Notification::make()->title('Patientez avant un nouveau test.')->warning()->send();return;}RateLimiter::hit($key,300);try{if(in_array(config('mail.default'),['log','array'],true))throw new \RuntimeException('Transport non réel');Mail::to($u->email)->send(new ReparaliMaintenanceAlert(ReparaliMaintenanceAlerts::sample($this->stage,$u->name),true));Notification::make()->title('E-mail de test transmis au transport de messagerie')->success()->send();}catch(\Throwable $e){Notification::make()->title('Envoi impossible — vérifiez la messagerie')->danger()->send();}}
 public function previewAlerts(): void {abort_unless(static::canAccess(),403);$this->stats=app(ReparaliMaintenanceAlerts::class)->run(true);}
 public function saveRule(): void {abort_unless(static::canAccess(),403);$r=$this->validate(['rule.brand'=>'required|string|max:120','rule.model'=>'required|string|max:120','rule.version'=>'required|string|max:120','rule.year'=>'required|integer|between:1886,2100','rule.fuel'=>'required|string|max:120','rule.category'=>['required',\Illuminate\Validation\Rule::in(ReparaliMaintenance::CATEGORIES)],'rule.interval_months'=>'nullable|integer|min:1|max:240','rule.interval_km'=>'nullable|integer|min:100|max:500000','rule.source'=>'required|string|min:10|max:500'])['rule'];if(empty($r['interval_months'])&&empty($r['interval_km'])){$this->addError('rule.interval_months','Indiquez au moins un intervalle.');return;}foreach(['interval_months','interval_km'] as $k)$r[$k]=empty($r[$k])?null:(int)$r[$k];DB::table('reparali_maintenance_catalog')->insert($r+['created_at'=>now(),'updated_at'=>now()]);Notification::make()->title('Préconisation ajoutée.')->success()->send();}
 public function deleteRule(int $id):void{abort_unless(static::canAccess(),403);DB::table('reparali_maintenance_catalog')->where('id',$id)->delete();Notification::make()->title('Préconisation retirée du catalogue.')->success()->send();}
 protected function getViewData(): array {return ['categories'=>ReparaliMaintenance::CATEGORIES,'catalog'=>DB::table('reparali_maintenance_catalog')->latest('id')->limit(100)->get(),'sent'=>DB::table('reparali_maintenance_alerts')->whereNotNull('sent_at')->count()];}
}

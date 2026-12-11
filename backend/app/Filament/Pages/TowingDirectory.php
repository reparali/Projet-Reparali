<?php
namespace App\Filament\Pages;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
class TowingDirectory extends Page {
 protected string $view='filament.pages.towing-directory';
 protected static ?string $title='Annuaire dépannage';
 protected static ?string $navigationLabel='Dépanneurs';
 protected static string|\BackedEnum|null $navigationIcon='heroicon-o-phone';
 protected static string|\UnitEnum|null $navigationGroup='Administration';
 public array $entry=['name'=>'','city'=>'','phone'=>'','lat'=>'','lon'=>'','hours'=>'','source'=>''];
 public bool $confirmed=false;
 public static function canAccess():bool{return (bool)auth()->user()?->is_admin;}
 public function saveEntry():void {abort_unless(static::canAccess(),403);$v=$this->validate(['entry.name'=>'required|string|max:120','entry.city'=>'required|string|max:120','entry.phone'=>'required|regex:/^\\+?[0-9 ()-]{6,30}$/','entry.lat'=>'required|numeric|between:-90,90','entry.lon'=>'required|numeric|between:-180,180','entry.hours'=>'nullable|string|max:200','entry.source'=>'required|string|max:500','confirmed'=>'accepted']);DB::table('reparali_towing')->insert($v['entry']+['verified_at'=>now(),'active'=>true,'created_at'=>now(),'updated_at'=>now()]);$this->reset('entry','confirmed');Notification::make()->title('Dépanneur publié')->success()->send();}
 public function disableEntry(int $id):void{abort_unless(static::canAccess(),403);DB::table('reparali_towing')->where('id',$id)->update(['active'=>false,'updated_at'=>now()]);}
 protected function getViewData():array{return ['rows'=>DB::table('reparali_towing')->latest('id')->limit(200)->get()];}
}

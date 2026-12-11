<?php
namespace App\Models;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable implements FilamentUser {
    use HasApiTokens, HasFactory, Notifiable;
    protected $fillable=['name','email','password'];
    protected $hidden=['password','remember_token'];
    protected function casts():array {return ['email_verified_at'=>'datetime','password'=>'hashed','is_admin'=>'boolean','reparali_trial_ends_at'=>'datetime','reparali_premium_until'=>'datetime'];}
    public function vehicles(){return $this->hasMany(Vehicle::class);}
    public function appointments(){return $this->hasMany(Appointment::class);}
    public function garage(){return $this->belongsTo(Garage::class);}
    public function canAccessPanel(Panel $panel): bool {return match($panel->getId()) {'admin'=>(bool)$this->is_admin,'garage'=>$this->garage_id!==null && $this->garage()->where('active',true)->where('verified_partner',true)->exists(),default=>false};}
}

<?php
namespace App\Models;

use App\Services\GarageProvisioner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Garage extends Model
{
    protected $fillable = [
        'name','slug','address','city','latitude','longitude','phone','email','website',
        'description','speciality','opening_hours','logo_url','verified_partner','active',
    ];
    protected function casts(): array { return ['verified_partner'=>'boolean','active'=>'boolean','latitude'=>'float','longitude'=>'float']; }
    public function appointments() { return $this->hasMany(Appointment::class); }
    public function services() { return $this->hasMany(GarageService::class); }
    public function invitations() { return $this->hasMany(GarageInvitation::class); }
    public function events() { return $this->hasMany(GarageEvent::class); }
    public function staff() { return $this->hasMany(User::class); }
    public function publicUrl(): string { return route('partners.show', ['slug' => $this->slug]); }

    protected static function booted(): void
    {
        static::creating(function (Garage $garage) {
            if (empty($garage->slug)) {
                $base = substr(Str::slug($garage->name) ?: 'garage', 0, 120);
                $slug = $base;
                $suffix = 2;
                while (static::query()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }
                $garage->slug = $slug;
            }
        });
        // Page /partenaires/{slug} immédiatement disponible après validation du partenariat.
        static::created(function (Garage $garage) {
            app(GarageProvisioner::class)->seedServices($garage);
            if ($garage->verified_partner && $garage->active) {
                app(GarageProvisioner::class)->inviteContact($garage);
            }
        });
        static::updated(function (Garage $garage) {
            if ($garage->wasChanged('verified_partner') && $garage->verified_partner && $garage->active) {
                app(GarageProvisioner::class)->inviteContact($garage);
            }
        });
    }
}

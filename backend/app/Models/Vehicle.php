<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Vehicle extends Model {
    protected $fillable=['user_id','local_id','plate','nickname','brand','model','version','year','fuel','vin','current_km','purchased_at','first_registered_at'];
    protected function casts():array {return ['year'=>'integer','current_km'=>'integer','purchased_at'=>'date:Y-m-d','first_registered_at'=>'date:Y-m-d'];}
    public function user(){return $this->belongsTo(User::class);} public function maintenances(){return $this->hasMany(Maintenance::class);} public function reminders(){return $this->hasMany(Reminder::class);}
}

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Reminder extends Model {
    protected $fillable=['vehicle_id','local_id','label','due_date','due_km','done'];
    protected function casts():array {return ['due_date'=>'date:Y-m-d','due_km'=>'integer','done'=>'boolean'];}
    public function vehicle(){return $this->belongsTo(Vehicle::class);}
}

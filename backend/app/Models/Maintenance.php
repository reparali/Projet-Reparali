<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Maintenance extends Model {
    protected $fillable=['vehicle_id','local_id','category','performed_at','km','price','provider','note','document_path','document_name'];
    protected function casts():array {return ['price'=>'decimal:2','km'=>'integer','performed_at'=>'date:Y-m-d'];}
    public function vehicle(){return $this->belongsTo(Vehicle::class);}
}

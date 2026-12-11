<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GarageEvent extends Model
{
    protected $fillable = ['garage_id','appointment_id','kind','label'];
    public function garage() { return $this->belongsTo(Garage::class); }
}

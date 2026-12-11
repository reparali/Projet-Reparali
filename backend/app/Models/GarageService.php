<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GarageService extends Model
{
    protected $fillable = ['garage_id','name','description','duration_minutes','price_from','active','sort_order'];
    protected function casts(): array { return ['active'=>'boolean','price_from'=>'decimal:2','duration_minutes'=>'integer']; }
    public function garage() { return $this->belongsTo(Garage::class); }
}

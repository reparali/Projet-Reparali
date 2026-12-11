<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GarageInvitation extends Model
{
    protected $fillable = ['garage_id','email','token_hash','expires_at','accepted_at'];
    protected $hidden = ['token_hash'];
    protected function casts(): array { return ['expires_at'=>'datetime', 'accepted_at'=>'datetime']; }
    public function garage() { return $this->belongsTo(Garage::class); }
}

<?php
namespace App\Models;

use App\Services\GarageNotifications;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'user_id','vehicle_id','garage_id','service_id','requested_day','requested_time',
        'client_name','client_contact','message','status','source','internal_note','processed_at',
    ];
    protected function casts(): array { return ['requested_day'=>'date:Y-m-d','processed_at'=>'datetime']; }
    public function garage() { return $this->belongsTo(Garage::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function service() { return $this->belongsTo(GarageService::class, 'service_id'); }

    protected static function booted(): void
    {
        static::created(fn (Appointment $booking) => app(GarageNotifications::class)->created($booking));
        static::updated(function (Appointment $booking) {
            if ($booking->wasChanged('status')) {
                app(GarageNotifications::class)->statusChanged($booking);
            }
        });
    }
}

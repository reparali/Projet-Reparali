<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Garage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GaragePageController extends Controller
{
    private function published(string $slug): Garage
    {
        return Garage::query()->where('slug', $slug)
            ->where('active', true)->where('verified_partner', true)->firstOrFail();
    }
    public function show(string $slug)
    {
        $garage = $this->published($slug);
        $services = $garage->services()->where('active', true)->orderBy('sort_order')->orderBy('name')->get();
        return view('partner.show', compact('garage','services'));
    }
    public function book(Request $request, string $slug)
    {
        $garage = $this->published($slug);
        // Anti-spam de base : champ invisible pour les robots + limitation par IP au niveau route.
        $data = $request->validate([
            'website_check' => ['nullable','size:0'],
            'client_name' => ['required','string','min:2','max:120'],
            'client_contact' => ['required','string','min:5','max:120'],
            'requested_day' => ['required','date','after_or_equal:today','before_or_equal:'.today()->addMonths(6)->toDateString()],
            'requested_time' => ['nullable','date_format:H:i'],
            'service_id' => ['nullable','integer', Rule::exists('garage_services','id')->where(fn($q) => $q->where('garage_id',$garage->id)->where('active', true))],
            'message' => ['nullable','string','max:2000'],
            'privacy_consent' => ['accepted'],
        ]);
        if (!empty($data['website_check'])) abort(422);
        $booking = Appointment::create([
            'user_id' => null, 'garage_id' => $garage->id,
            'service_id' => $data['service_id'] ?? null,
            'client_name' => $data['client_name'],
            'client_contact' => $data['client_contact'],
            'requested_day' => $data['requested_day'],
            'requested_time' => $data['requested_time'] ?? null,
            'message' => $data['message'] ?? null,
            'source' => 'site_web', 'status' => 'pending',
        ]);
        return redirect()->route('partners.show', ['slug'=>$garage->slug])
            ->with('booking_success', 'Votre demande #'.$booking->id.' a bien été transmise. Le garage doit la confirmer.');
    }
}

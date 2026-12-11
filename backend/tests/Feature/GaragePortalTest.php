<?php
namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Garage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GaragePortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_each_new_garage_gets_unique_url_and_inactive_draft_services(): void
    {
        $first = Garage::create(['name'=>'Atelier Réunion','verified_partner'=>false]);
        $second = Garage::create(['name'=>'Atelier Réunion','verified_partner'=>false]);
        $this->assertEquals('atelier-reunion',$first->slug);
        $this->assertEquals('atelier-reunion-2',$second->slug);
        $this->assertEquals(6,$first->services()->count());
        $this->assertEquals(0,$first->services()->where('active',true)->count());
        $this->get('/partenaires/'.$first->slug)->assertNotFound();
    }

    public function test_partner_can_receive_public_booking_without_mobile_account(): void
    {
        $garage = Garage::create(['name'=>'Garage Démo','verified_partner'=>true,'active'=>true]);
        $service = $garage->services()->firstOrFail();
        $service->update(['active'=>true]);
        $this->get('/partenaires/'.$garage->slug)->assertOk()->assertSee('Garage Démo');
        $this->post('/partenaires/'.$garage->slug.'/reserver', [
            'client_name'=>'Client Essai','client_contact'=>'client@example.fr',
            'requested_day'=>today()->addDays(3)->toDateString(),
            'requested_time'=>'10:30','service_id'=>$service->id,
            'privacy_consent'=>'1',
        ])->assertRedirect('/partenaires/'.$garage->slug);
        $this->assertDatabaseHas('appointments',[
            'garage_id'=>$garage->id,'user_id'=>null,'source'=>'site_web',
            'status'=>'pending','service_id'=>$service->id,
        ]);
    }

    public function test_mobile_booking_cannot_use_service_from_another_garage(): void
    {
        $user = User::factory()->create();
        $first = Garage::create(['name'=>'Garage Un','verified_partner'=>true,'active'=>true]);
        $second = Garage::create(['name'=>'Garage Deux','verified_partner'=>true,'active'=>true]);
        $service = $second->services()->firstOrFail();
        $service->update(['active'=>true]);
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/appointments',[
            'garage_id'=>$first->id,'service_id'=>$service->id,
            'client_name'=>'Client Test','client_contact'=>'client@example.fr',
            'requested_day'=>today()->addDays(3)->toDateString(),
        ])->assertStatus(422);
        $this->assertEquals(0, Appointment::count());
    }

    public function test_unverified_garage_cannot_receive_bookings(): void
    {
        $user = User::factory()->create();
        $garage = Garage::create(['name'=>'Garage non vérifié','active'=>true,'verified_partner'=>false]);
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/appointments',[
            'garage_id'=>$garage->id,'client_name'=>'Client Test','client_contact'=>'client@example.fr',
            'requested_day'=>today()->addDays(3)->toDateString(),
        ])->assertStatus(422);
        $this->get('/partenaires/'.$garage->slug)->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Filament\Garage\Resources\GarageAppointmentResource;
use App\Filament\Garage\Widgets\GarageCockpit;
use App\Models\Appointment;
use App\Models\Garage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GarageStudioV3Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function partner(string $name): array
    {
        $garage = Garage::create(['name' => $name, 'active' => true, 'verified_partner' => true]);
        $user = User::factory()->create();
        $user->garage_id = $garage->id;
        $user->save();
        return [$garage, $user];
    }

    public function test_garage_can_only_query_its_own_bookings(): void
    {
        [$garageA, $partnerA] = $this->partner('Atelier A');
        [$garageB, $partnerB] = $this->partner('Atelier B');
        $one = Appointment::create([
            'garage_id' => $garageA->id, 'client_name' => 'Client Alpha',
            'client_contact' => 'alpha@example.test', 'requested_day' => today()->addDay(), 'status' => 'pending',
        ]);
        Appointment::create([
            'garage_id' => $garageB->id, 'client_name' => 'Client Beta',
            'client_contact' => 'beta@example.test', 'requested_day' => today()->addDay(), 'status' => 'pending',
        ]);

        $this->actingAs($partnerA);
        $this->assertSame([$one->id], GarageAppointmentResource::getEloquentQuery()->pluck('id')->all());
        $data = (new GarageCockpit())->getCockpitData();
        $this->assertSame(1, $data['counts']['pending']);
        $this->assertSame('Client Alpha', $data['pending']->first()->client_name);

        $this->actingAs($partnerB);
        $this->assertSame(1, GarageAppointmentResource::getEloquentQuery()->count());
        $this->assertSame('Client Beta', GarageAppointmentResource::getEloquentQuery()->first()->client_name);
    }

    public function test_a_mobile_request_is_assigned_to_selected_garage_and_status_is_shared(): void
    {
        [$target, $partner] = $this->partner('Garage cible');
        [$other] = $this->partner('Garage voisin');
        $driver = User::factory()->create();
        Sanctum::actingAs($driver);
        $response = $this->postJson('/api/v1/appointments', [
            'garage_id' => $target->id,
            'client_name' => 'Automobiliste Test',
            'client_contact' => 'client@example.test',
            'requested_day' => today()->addDays(2)->toDateString(),
            'requested_time' => '10:00',
        ]);
        $response->assertCreated()->assertJsonPath('garage_id', $target->id);
        $appointmentId = $response->json('id');
        $this->assertDatabaseHas('appointments', ['id'=>$appointmentId,'garage_id'=>$target->id,'status'=>'pending']);

        $this->actingAs($partner);
        $this->assertTrue(GarageAppointmentResource::getEloquentQuery()->whereKey($appointmentId)->exists());
        $this->assertFalse(GarageAppointmentResource::getEloquentQuery()->where('garage_id', $other->id)->exists());
        Appointment::findOrFail($appointmentId)->update(['status'=>'accepted','processed_at'=>now()]);
        Sanctum::actingAs($driver);
        $this->getJson('/api/v1/appointments')->assertOk()->assertJsonFragment(['id'=>$appointmentId,'status'=>'accepted']);
    }
}

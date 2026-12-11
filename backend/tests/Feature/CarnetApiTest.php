<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CarnetApiTest extends TestCase {
    use RefreshDatabase;
    public function test_anonymous_cannot_access_vehicles():void {
        $this->getJson('/api/v1/vehicles')->assertUnauthorized();
    }
    public function test_register_login_and_create_vehicle():void {
        $this->postJson('/api/v1/register',[
            'name'=>'Client Test','email'=>'client@example.com',
            'password'=>'MonMotDePasseLong2026!','password_confirmation'=>'MonMotDePasseLong2026!'
        ])->assertCreated()->assertJsonStructure(['token','user','sync_version']);
        $user=User::where('email','client@example.com')->firstOrFail();
        $this->actingAs($user)->postJson('/api/v1/vehicles',[
            'brand'=>'Fiat','model'=>'Grande Punto','nickname'=>'Ma voiture','current_km'=>120000
        ])->assertCreated()->assertJsonPath('brand','Fiat');
    }
    public function test_vehicle_isolation_between_users():void {
        $owner=User::factory()->create();$other=User::factory()->create();
        $v=Vehicle::create(['user_id'=>$owner->id,'nickname'=>'Privé','brand'=>'Fiat','model'=>'Punto','current_km'=>100]);
        $this->actingAs($other)->getJson('/api/v1/vehicles')->assertOk()->assertJsonCount(0);
        $this->actingAs($other)->deleteJson('/api/v1/vehicles/'.$v->id)->assertNotFound();
        $this->assertDatabaseHas('vehicles',['id'=>$v->id]);
    }
    public function test_cloud_backup_round_trip_and_conflict():void {
        $user=User::factory()->create();
        $payload=['expected_version'=>0,'data'=>[
            'version'=>1,'vehicles'=>[['id'=>1,'brand'=>'Fiat','model'=>'Punto','nickname'=>'La Punto','current_km'=>200000]],
            'services'=>[['id'=>1,'vehicle_id'=>1,'category'=>'Vidange','performed_at'=>'2026-11-01','km'=>199000,'price'=>70]],
            'reminders'=>[['id'=>1,'vehicle_id'=>1,'label'=>'Révision','due_km'=>210000,'done'=>0]]
        ]];
        $this->actingAs($user)->putJson('/api/v1/snapshot',$payload)->assertOk()->assertJsonPath('sync_version',1);
        $this->actingAs($user)->getJson('/api/v1/snapshot')->assertOk()->assertJsonPath('data.vehicles.0.brand','Fiat');
        $this->actingAs($user)->putJson('/api/v1/snapshot',$payload)->assertUnprocessable();
    }
}

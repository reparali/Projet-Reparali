<?php
namespace Tests\Feature;

use App\Jobs\SendReparaliCode;
use App\Models\{User,Garage};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReparaliWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_requires_an_email_code_before_access(): void
    {
        Bus::fake([SendReparaliCode::class]);
        $this->post('/reparali/inscription',[
            'name'=>'Compte Test','email'=>'test-reparali@example.net',
            'password'=>'MotDePasseTresFort+2026','password_confirmation'=>'MotDePasseTresFort+2026',
        ])->assertRedirect('/reparali/verification');
        $user=User::where('email','test-reparali@example.net')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->reparali_trial_ends_at);
        Bus::assertDispatched(SendReparaliCode::class);
        $this->get('/reparali/espace')->assertStatus(302); // requiert une session connectée
    }

    public function test_verified_trial_unlocks_premium(): void
    {
        $u=User::create(['name'=>'Premium Test','email'=>'premium-test@example.net',
            'password'=>'MotDePasseTresFort+2026']);
        $u->forceFill(['email_verified_at'=>now(), 'reparali_trial_ends_at'=>now()->addDays(30)])->save();
        $this->assertTrue(\App\Services\ReparaliPlan::premium($u->fresh()));
        $u->forceFill(['reparali_trial_ends_at'=>now()->subDay()])->save();
        $this->assertFalse(\App\Services\ReparaliPlan::premium($u->fresh()));
    }

    public function test_partner_booking_is_associated_to_only_the_chosen_garage(): void
    {
        $u=User::create(['name'=>'Test','email'=>'requester@example.net','password'=>'MotDePasseTresFort+2026']);
        $u->forceFill(['email_verified_at'=>now(),'reparali_trial_ends_at'=>now()->addDays(30)])->save();
        $a=Garage::create(['name'=>'Garage Alpha','active'=>true,'verified_partner'=>true,'city'=>'Saint-Denis']);
        $b=Garage::create(['name'=>'Garage Beta','active'=>true,'verified_partner'=>true,'city'=>'Saint-Paul']);
        $this->actingAs($u)->post('/reparali/reservations',[
            'garage_id'=>$a->id,'requested_day'=>now()->addWeek()->format('Y-m-d'),
            'client_name'=>'Test','client_contact'=>'requester@example.net',
        ])->assertRedirect('/reparali/espace/reservations');
        $this->assertDatabaseHas('appointments',['user_id'=>$u->id,'garage_id'=>$a->id,'status'=>'pending']);
        $this->assertDatabaseMissing('appointments',['user_id'=>$u->id,'garage_id'=>$b->id]);
    }
}

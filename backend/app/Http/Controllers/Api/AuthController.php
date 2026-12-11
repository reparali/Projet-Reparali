<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReparaliPlan;
use App\Services\ReparaliVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $r, ReparaliVerification $verification)
    {
        $v = $r->validate([
            'name'=>'required|string|max:120', 'email'=>'required|email|max:255|unique:users,email',
            'password'=>'required|string|min:12|max:128|confirmed', 'device_name'=>'sometimes|string|max:100',
        ]);
        $consent=\App\Services\ReparaliV7::validateRegistration($r,true);
        $u=\Illuminate\Support\Facades\DB::transaction(function()use($v,$consent){$u=User::create(['name'=>$v['name'],'email'=>strtolower($v['email']),'password'=>$v['password']]);\App\Services\ReparaliV7::record($u->id,$consent);return $u;});
        return $this->challenge($u,$verification);
    }
    private function challenge(User $u, ReparaliVerification $verification) {
        return response()->json(['verification_required'=>true,'email'=>$u->email,
            'challenge_id'=>$verification->send($u),'message'=>'Saisissez le code reçu par e-mail.'],202);
    }
    public function verify(Request $r, ReparaliVerification $verification) {
        $v=$r->validate(['challenge_id'=>'required|uuid','code'=>['required','regex:/^[0-9]{4}$/'],'device_name'=>'sometimes|string|max:100']);
        return $this->session($verification->verify($v['challenge_id'],$v['code']),$v['device_name']??'Réparali Android');
    }
    public function resend(Request $r, ReparaliVerification $verification) {
        $v=$r->validate(['challenge_id'=>'required|uuid']);
        return ['challenge_id'=>$verification->resend($v['challenge_id'])];
    }
    public function login(Request $r, ReparaliVerification $verification) {
        $v=$r->validate(['email'=>'required|email','password'=>'required|string','device_name'=>'sometimes|string|max:100']);
        $u=User::where('email',strtolower($v['email']))->first();
        if(!$u||!Hash::check($v['password'],$u->password))
            throw ValidationException::withMessages(['email'=>['Identifiants incorrects.']]);
        return $this->challenge($u,$verification);
    }
    private function session(User $u, string $device): array
    {
        return ['token'=>$u->createToken($device)->plainTextToken,
            'user'=>$u->only(['id','name','email']), 'sync_version'=>$u->sync_version,
            'plan'=>ReparaliPlan::state($u)];
    }
    public function me(Request $r)
    {
        return ['user'=>$r->user()->only(['id','name','email']),
            'sync_version'=>$r->user()->sync_version,'plan'=>ReparaliPlan::state($r->user())];
    }
    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()?->delete();
        return ['ok'=>true];
    }
}

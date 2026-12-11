<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReparaliVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReparaliAuthController extends Controller
{
    public function form(Request $r, string $mode='connexion')
    {
        abort_unless(in_array($mode,['connexion','inscription'],true),404);
        $legal=$mode==='inscription'?\App\Services\ReparaliV7::legal():null;
        return view('reparali.auth',compact('mode','legal'));
    }
    public function register(Request $r, ReparaliVerification $verify)
    {
        $v=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:255|unique:users,email',
            'password'=>'required|string|min:12|max:128|confirmed']);
        $consent=\App\Services\ReparaliV7::validateRegistration($r,false);
        $u=\Illuminate\Support\Facades\DB::transaction(function()use($v,$consent){$u=User::create(['name'=>$v['name'],'email'=>Str::lower($v['email']),'password'=>$v['password']]);\App\Services\ReparaliV7::record($u->id,$consent);return $u;});
        $r->session()->put('reparali_pending_email',$u->email);
        $r->session()->put('reparali_pending_challenge',$verify->send($u));
        return redirect()->route('reparali.verify.form')->with('success','Compte créé. Vérifie ton e-mail avec le code reçu.');
    }
    public function login(Request $r, ReparaliVerification $verify)
    {
        $v=$r->validate(['email'=>'required|email','password'=>'required|string']);
        $v['email']=Str::lower($v['email']);
        $u=User::where('email',$v['email'])->first();
        if(!$u || !Hash::check($v['password'],$u->password))
            throw ValidationException::withMessages(['email'=>'Identifiants incorrects.']);
        $r->session()->regenerate();
        $r->session()->put('reparali_pending_email',$u->email);
        $r->session()->put('reparali_pending_challenge',$verify->send($u));
        $r->session()->put('reparali_pending_remember',$r->boolean('remember'));
        return redirect()->route('reparali.verify.form');
    }
    public function verifyForm(Request $r)
    {
        $email=$r->session()->get('reparali_pending_email');
        if(!$email || !$r->session()->get('reparali_pending_challenge')) return redirect()->route('reparali.login');
        return view('reparali.verify',compact('email'));
    }
    public function verify(Request $r, ReparaliVerification $verify)
    {
        $v=$r->validate(['code'=>['required','regex:/^[0-9]{4}$/']]);
        $email=$r->session()->get('reparali_pending_email');
        if(!$email) return redirect()->route('reparali.login');
        $id=$r->session()->get('reparali_pending_challenge');
        if(!$id) return redirect()->route('reparali.login');
        $u=$verify->verify($id,$v['code']);
        Auth::login($u,$r->session()->get('reparali_pending_remember',false));
        $r->session()->regenerate();
        $r->session()->forget(['reparali_pending_email','reparali_pending_challenge','reparali_pending_remember']);
        return redirect()->intended(route('reparali.app'));
    }
    public function resend(Request $r, ReparaliVerification $verify) {
        $id=$r->session()->get('reparali_pending_challenge');
        if(!$id) return redirect()->route('reparali.login');
        $r->session()->put('reparali_pending_challenge',$verify->resend($id));
        return back()->with('success','Un nouveau code a été envoyé.');
    }
    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('reparali.home');
    }
    public function forgot(Request $r)
    {
        return view('reparali.forgot');
    }
    public function sendReset(Request $r)
    {
        $v=$r->validate(['email'=>'required|email']);
        Password::sendResetLink(['email'=>Str::lower($v['email'])]);
        return back()->with('success','Si ce compte existe, un lien de réinitialisation a été envoyé.');
    }
    public function resetForm(Request $r, string $token)
    {
        return view('reparali.reset', ['token'=>$token,'email'=>$r->query('email')]);
    }
    public function reset(Request $r)
    {
        $v=$r->validate(['token'=>'required','email'=>'required|email','password'=>'required|min:12|max:128|confirmed']);
        $status=Password::reset($v,function(User $u,$password){
            $u->forceFill(['password'=>$password,'remember_token'=>Str::random(60)])->save();
            $u->tokens()->delete();
        });
        if($status!==Password::PASSWORD_RESET) throw ValidationException::withMessages(['email'=>'Lien expiré ou invalide.']);
        return redirect()->route('reparali.login')->with('success','Mot de passe modifié. Connecte-toi.');
    }
}

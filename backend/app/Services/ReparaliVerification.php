<?php
namespace App\Services;
use App\Jobs\SendReparaliCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class ReparaliVerification
{
    private function hash(string $id, string $code): string {
        return hash_hmac('sha256', $id.'|'.$code, (string) config('app.key'));
    }
    private function error(string $message): never {
        throw ValidationException::withMessages(['code'=>$message]);
    }
    public function send(User $user): string {
        if(in_array(config('mail.default'),['log','array'],true)) $this->error('Envoi du code temporairement indisponible.');
        $id=(string) Str::uuid();
        $code=str_pad((string) random_int(0,9999),4,'0',STR_PAD_LEFT);
        DB::transaction(function() use($user,$id,$code) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $table=DB::table('reparali_login_challenges');
            $table->where('expires_at','<',now()->subDay())->delete();
            if(DB::table('reparali_login_challenges')->where('user_id',$user->id)->where('sent_at','>',now()->subSeconds(60))->exists())
                $this->error('Attendez 60 secondes avant de demander un nouveau code.');
            // A new challenge invalidates previous codes for the same account.
            DB::table('reparali_login_challenges')->where('user_id',$user->id)->delete();
            DB::table('reparali_login_challenges')->insert(['id'=>$id,'user_id'=>$user->id,'code_hash'=>$this->hash($id,$code),'password_hash'=>hash_hmac('sha256',$user->password,(string)config('app.key')),'attempts'=>0,'sent_at'=>now(),'expires_at'=>now()->addMinutes(10)]);
        });
        try { SendReparaliCode::dispatchSync($user->email,$code); }
        catch(\Throwable $e) { DB::table('reparali_login_challenges')->where('id',$id)->delete(); report($e); $this->error('Envoi du code impossible. Réessayez dans quelques instants.'); }
        return $id;
    }
    public function resend(string $id): string {
        $row=DB::table('reparali_login_challenges')->where('id',$id)->first();
        if(!$row || Carbon::parse($row->expires_at)->addMinutes(10)->isPast()) $this->error('Veuillez recommencer la connexion.');
        $user=User::find($row->user_id);
        if(!$user || !hash_equals($row->password_hash,hash_hmac('sha256',$user->password,(string)config('app.key')))) $this->error('Veuillez recommencer la connexion.');
        return $this->send($user);
    }
    public function verify(string $id,string $code): User {
        // Return an error from the transaction, then throw OUTSIDE it so failed attempts commit.
        $result=DB::transaction(function() use($id,$code) {
            $row=DB::table('reparali_login_challenges')->where('id',$id)->lockForUpdate()->first();
            if(!$row || Carbon::parse($row->expires_at)->isPast() || $row->attempts>=5) return null;
            if(!hash_equals($row->code_hash,$this->hash($id,$code))) {
                DB::table('reparali_login_challenges')->where('id',$id)->increment('attempts');
                return false;
            }
            $user=User::find($row->user_id);
            if(!$user || !hash_equals($row->password_hash,hash_hmac('sha256',$user->password,(string)config('app.key')))) return null;
            if(!$user->email_verified_at) $user->forceFill(['email_verified_at'=>now(),'reparali_trial_ends_at'=>$user->reparali_trial_ends_at??now()->addDays(30)])->save();
            DB::table('reparali_login_challenges')->where('id',$id)->delete();
            return $user->fresh();
        });
        if($result===false) $this->error('Code incorrect.');
        if(!$result) $this->error('Code expiré ou trop de tentatives. Demandez un nouveau code.');
        return $result;
    }
}

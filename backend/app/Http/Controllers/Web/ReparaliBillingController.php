<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReparaliBillingController extends Controller
{
    private function configured(): bool
    {
        return (bool) (config('reparali.stripe.secret') && config('reparali.stripe.price_id'));
    }

    private function stripe(array $params, string $endpoint): array
    {
        $response=Http::withToken((string) config('reparali.stripe.secret'))
            ->asForm()->timeout(20)->post('https://api.stripe.com/v1/'.$endpoint,$params);
        if(!$response->successful()) {
            Log::warning('Réparali Stripe request rejected',['endpoint'=>$endpoint,'status'=>$response->status()]);
            abort(502,'Le paiement est momentanément indisponible.');
        }
        return $response->json();
    }

    public function checkout(Request $r)
    {
        abort_unless($this->configured(),503,'Les paiements ne sont pas encore activés.');
        $u=$r->user();
        abort_unless($u && $u->email_verified_at,403);
        // Période d'essai gratuite offerte lors de la vérification ; pas de second essai Stripe.
        if($u->reparali_subscription_status==='active') return redirect()->route('reparali.app',['tab'=>'abonnement']);
        abort_if($u->reparali_trial_ends_at && $u->reparali_trial_ends_at->isFuture(),403,'L’essai offert est en cours. Aucun paiement n’est requis avant son expiration.');
        $params=[
            'mode'=>'subscription',
            'line_items[0][price]'=>config('reparali.stripe.price_id'),
            'line_items[0][quantity]'=>1,
            'client_reference_id'=>(string)$u->id,
            'subscription_data[metadata][reparali_user_id]'=>(string)$u->id,
            'success_url'=>route('reparali.app',['tab'=>'abonnement']).'?paiement=retour',
            'cancel_url'=>route('reparali.app',['tab'=>'abonnement']).'?paiement=annule',
            'allow_promotion_codes'=>'true',
        ];
        if($u->reparali_stripe_customer_id) $params['customer']=$u->reparali_stripe_customer_id;
        else $params['customer_email']=$u->email;
        $session=$this->stripe($params,'checkout/sessions');
        abort_unless(isset($session['url']) && str_starts_with($session['url'],'https://checkout.stripe.com/'),502);
        return redirect()->away($session['url']);
    }

    public function portal(Request $r)
    {
        abort_unless($this->configured(),503);
        $u=$r->user();
        abort_unless($u && $u->reparali_stripe_customer_id,404);
        $session=$this->stripe(['customer'=>$u->reparali_stripe_customer_id,
            'return_url'=>route('reparali.app',['tab'=>'abonnement'])],'billing_portal/sessions');
        abort_unless(isset($session['url']) && str_starts_with($session['url'],'https://billing.stripe.com/'),502);
        return redirect()->away($session['url']);
    }

    // Point d'entrée sans session : seule la signature Stripe peut autoriser un changement d'abonnement.
    public function webhook(Request $r)
    {
        $secret=(string) config('reparali.stripe.webhook_secret');
        $header=(string) $r->header('Stripe-Signature');
        $raw=$r->getContent();
        if(!$secret || !$header || strlen($raw)>262144) return response('Signature missing',400);
        $pieces=[];
        foreach(explode(',',$header) as $part) {
            $pair=explode('=',trim($part),2);
            if(count($pair)===2) $pieces[$pair[0]][]=$pair[1];
        }
        $timestamp=$pieces['t'][0]??null;
        if(!ctype_digit((string)$timestamp) || abs(time()-(int)$timestamp)>300) return response('Bad timestamp',400);
        $expected=hash_hmac('sha256',$timestamp.'.'.$raw,$secret);
        $valid=false;
        foreach($pieces['v1']??[] as $candidate) if(hash_equals($expected,$candidate)) $valid=true;
        if(!$valid) return response('Invalid signature',400);
        $event=json_decode($raw,true);
        if(!is_array($event)||!isset($event['id'],$event['type'],$event['data']['object'])) return response('Invalid event',400);
        DB::transaction(function() use ($event) {
            // Insertion unique = anti-double-traitement des webhooks répétés.
            $inserted=DB::table('reparali_payment_events')->insertOrIgnore([
                'stripe_event_id'=>$event['id'],'event_type'=>$event['type'],'processed_at'=>now()]);
            if(!$inserted)return;
            $obj=$event['data']['object'];
            if($event['type']==='checkout.session.completed') {
                if(($obj['mode']??null)!=='subscription')return;
                $u=User::find((int)($obj['client_reference_id']??0));
                if($u && ($obj['customer_details']['email']??$u->email)===$u->email) {
                    $u->reparali_stripe_customer_id=$obj['customer']??$u->reparali_stripe_customer_id;
                    $u->reparali_stripe_subscription_id=$obj['subscription']??$u->reparali_stripe_subscription_id;
                    $u->save();
                }
            }
            if(in_array($event['type'],['customer.subscription.created','customer.subscription.updated','customer.subscription.deleted'],true)) {
                $u=User::query()->where('reparali_stripe_subscription_id',$obj['id']??'__unknown__')->first();
                if(!$u && !empty($obj['metadata']['reparali_user_id'])) $u=User::find((int)$obj['metadata']['reparali_user_id']);
                if(!$u) return;
                if($u->reparali_stripe_customer_id && $u->reparali_stripe_customer_id!==($obj['customer']??null))return;
                $status=$event['type']==='customer.subscription.deleted'?'canceled':($obj['status']??'incomplete');
                $period=$obj['current_period_end']??($obj['items']['data'][0]['current_period_end']??null);
                $u->reparali_stripe_customer_id=$obj['customer']??$u->reparali_stripe_customer_id;
                $u->reparali_stripe_subscription_id=$obj['id']??$u->reparali_stripe_subscription_id;
                $u->reparali_subscription_status=$status;
                // Ne pas prolonger un ancien droit si le statut est annulé/paiement en échec.
                $u->reparali_premium_until=$status==='active' && $period
                    ? \Illuminate\Support\Carbon::createFromTimestamp((int)$period) : null;
                $u->save();
            }
        },3);
        return response('OK',200);
    }
}

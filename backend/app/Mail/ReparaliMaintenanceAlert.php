<?php
namespace App\Mail;
use Illuminate\Mail\Mailable;
class ReparaliMaintenanceAlert extends Mailable {
 public function __construct(public array $alert,public bool $test=false){}
 public function build(){return $this->subject(($this->test?'[TEST] ':'').'Réparali — '.$this->alert['title'])->view('emails.reparali.maintenance-alert')->text('emails.reparali.maintenance-alert-text');}
}

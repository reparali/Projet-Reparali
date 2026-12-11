<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('reparali_v7_consents',function(Blueprint $t){$t->id();$t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();$t->string('version',64);$t->timestamp('accepted_at');$t->timestamp('privacy_read_at');});
  Schema::create('reparali_v7_captcha',function(Blueprint $t){$t->string('ticket_hash',64)->primary();$t->timestamp('expires_at')->index();$t->boolean('verified')->default(false);});
  Schema::create('reparali_towing',function(Blueprint $t){$t->id();$t->string('name',120);$t->string('city',120)->index();$t->string('phone',30);$t->decimal('lat',10,7);$t->decimal('lon',10,7);$t->string('hours',200)->nullable();$t->string('source',500);$t->timestamp('verified_at');$t->boolean('active')->default(false);$t->timestamps();});
 }
 public function down():void {Schema::dropIfExists('reparali_towing');Schema::dropIfExists('reparali_v7_captcha');Schema::dropIfExists('reparali_v7_consents');}
};

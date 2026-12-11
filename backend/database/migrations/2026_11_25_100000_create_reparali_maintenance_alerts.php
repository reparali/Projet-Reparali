<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('vehicles',function(Blueprint $t){$t->date('first_registered_at')->nullable();});
  Schema::table('users',function(Blueprint $t){$t->boolean('maintenance_emails')->default(true);});
  Schema::create('reparali_maintenance_catalog',function(Blueprint $t){$t->id();foreach(['brand','model','version','fuel'] as $f)$t->string($f,120);$t->unsignedSmallInteger('year');$t->string('category',100);$t->unsignedSmallInteger('interval_months')->nullable();$t->unsignedInteger('interval_km')->nullable();$t->string('source',500);$t->timestamps();});
  Schema::create('reparali_maintenance_plans',function(Blueprint $t){$t->id();$t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();$t->string('category',100);$t->unsignedSmallInteger('interval_months')->nullable();$t->unsignedInteger('interval_km')->nullable();$t->string('source',500);$t->string('source_kind',20)->default('personal');$t->string('vehicle_signature',64);$t->timestamps();$t->unique(['vehicle_id','category']);});
  Schema::create('reparali_maintenance_alerts',function(Blueprint $t){$t->id();$t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();$t->string('event_key',64)->unique();$t->timestamp('sent_at')->nullable();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('reparali_maintenance_alerts');Schema::dropIfExists('reparali_maintenance_plans');Schema::dropIfExists('reparali_maintenance_catalog');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('maintenance_emails'));Schema::table('vehicles',fn(Blueprint $t)=>$t->dropColumn('first_registered_at'));}
};

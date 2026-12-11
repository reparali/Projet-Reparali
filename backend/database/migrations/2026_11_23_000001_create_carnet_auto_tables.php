<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->unsignedInteger('sync_version')->default(0);
            $table->foreignId('garage_id')->nullable();
        });
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('local_id')->nullable();
            $table->string('plate', 24)->nullable(); $table->string('nickname');
            $table->string('brand'); $table->string('model'); $table->string('version')->nullable();
            $table->unsignedSmallInteger('year')->nullable(); $table->string('fuel', 40)->nullable();
            $table->string('vin', 32)->nullable(); $table->unsignedInteger('current_km')->default(0);
            $table->date('purchased_at')->nullable(); $table->timestamps();
            $table->unique(['user_id','local_id']); $table->index(['user_id','plate']);
        });
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id(); $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('local_id')->nullable();
            $table->string('category',100); $table->date('performed_at');
            $table->unsignedInteger('km')->default(0); $table->decimal('price',10,2)->default(0);
            $table->string('provider')->nullable(); $table->text('note')->nullable();
            $table->string('document_path')->nullable(); $table->string('document_name')->nullable();
            $table->timestamps(); $table->unique(['vehicle_id','local_id']);
        });
        Schema::create('reminders', function (Blueprint $table) {
            $table->id(); $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('local_id')->nullable(); $table->string('label');
            $table->date('due_date')->nullable(); $table->unsignedInteger('due_km')->nullable();
            $table->boolean('done')->default(false); $table->timestamps();
            $table->unique(['vehicle_id','local_id']);
        });
        Schema::create('garages', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('address')->nullable();
            $table->string('city')->nullable(); $table->decimal('latitude',10,7)->nullable();
            $table->decimal('longitude',10,7)->nullable(); $table->string('phone',50)->nullable();
            $table->string('email')->nullable(); $table->string('website')->nullable();
            $table->boolean('verified_partner')->default(false);
            $table->boolean('active')->default(true); $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('garage_id')->references('id')->on('garages')->nullOnDelete();
        });
        Schema::create('appointments', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('garage_id')->constrained()->cascadeOnDelete();
            $table->date('requested_day'); $table->string('client_name');
            $table->string('client_contact'); $table->text('message')->nullable();
            $table->enum('status',['pending','accepted','declined','cancelled'])->default('pending');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('appointments');
        Schema::table('users', fn(Blueprint $t) => $t->dropForeign(['garage_id']));
        Schema::dropIfExists('garages'); Schema::dropIfExists('reminders');
        Schema::dropIfExists('maintenances'); Schema::dropIfExists('vehicles');
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn(['is_admin','garage_id','sync_version']));
    }
};

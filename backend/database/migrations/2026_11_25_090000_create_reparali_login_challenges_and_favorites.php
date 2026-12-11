<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('reparali_login_challenges',function(Blueprint $t){
            $t->uuid('id')->primary(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('code_hash',64); $t->string('password_hash',255); $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('sent_at'); $t->timestamp('expires_at')->index();
        });
        Schema::create('reparali_garage_favorites',function(Blueprint $t){
            $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('garage_key',160);
            $t->boolean('favorite')->default(true); $t->text('personal_note')->nullable();
            $t->primary(['user_id','garage_key']);
        });
    }
    public function down(): void { Schema::dropIfExists('reparali_garage_favorites'); Schema::dropIfExists('reparali_login_challenges'); }
};

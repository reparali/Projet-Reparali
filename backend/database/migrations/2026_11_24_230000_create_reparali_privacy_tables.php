<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reparali_privacy_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('marketing_opt_in')->default(false);
            $table->timestamp('marketing_changed_at')->nullable();
            $table->string('notice_version', 30)->nullable();
            $table->timestamp('notice_presented_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reparali_privacy_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('request_type', 32); // effacement, acces, rectification, opposition
            $table->string('status', 32)->default('pending');
            $table->string('subject', 160)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'request_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reparali_privacy_requests');
        Schema::dropIfExists('reparali_privacy_preferences');
    }
};

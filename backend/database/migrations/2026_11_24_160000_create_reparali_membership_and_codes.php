<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('reparali_trial_ends_at')->nullable();
            $table->timestamp('reparali_premium_until')->nullable();
            $table->string('reparali_stripe_customer_id')->nullable()->unique();
            $table->string('reparali_stripe_subscription_id')->nullable()->unique();
            $table->string('reparali_subscription_status', 32)->nullable();
        });

        Schema::create('reparali_verification_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('sent_at');
            $table->timestamps();
        });

        Schema::create('reparali_payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_event_id', 255)->unique();
            $table->string('event_type', 80);
            $table->timestamp('processed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reparali_payment_events');
        Schema::dropIfExists('reparali_verification_codes');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['reparali_stripe_customer_id']);
            $table->dropUnique(['reparali_stripe_subscription_id']);
            $table->dropColumn(['reparali_trial_ends_at', 'reparali_premium_until',
                'reparali_stripe_customer_id', 'reparali_stripe_subscription_id', 'reparali_subscription_status']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('garages', function (Blueprint $table) {
            $table->string('slug', 150)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('logo_url', 2048)->nullable();
            $table->string('opening_hours', 255)->nullable();
            $table->string('speciality', 120)->nullable();
        });

        // Le site est attribué également aux garages préexistants, sans écraser leurs données.
        foreach (DB::table('garages')->orderBy('id')->get(['id', 'name']) as $garage) {
            $base = Str::slug($garage->name) ?: 'garage';
            $base = substr($base, 0, 120);
            $slug = $base;
            $suffix = 2;
            while (DB::table('garages')->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix++;
            }
            DB::table('garages')->where('id', $garage->id)->update(['slug' => $slug]);
        }

        Schema::create('garage_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->decimal('price_from', 9, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['garage_id', 'active']);
        });

        // Catalogue initial des partenaires déjà existants avant l'extension.
        foreach (DB::table('garages')->get(['id']) as $oldGarage) {
            foreach ([
                ['Diagnostic & contrôle', 45], ['Vidange & entretien', 90],
                ['Freinage', 90], ['Pneumatiques', 60],
                ['Batterie & démarrage', 45], ['Autre intervention', 60],
            ] as $index => [$name, $duration]) {
                DB::table('garage_services')->insert([
                    'garage_id' => $oldGarage->id, 'name' => $name,
                    'duration_minutes' => $duration, 'sort_order' => $index * 10,
                    'active' => false, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('service_id')->nullable()->after('garage_id')->constrained('garage_services')->nullOnDelete();
            $table->time('requested_time')->nullable()->after('requested_day');
            $table->string('source', 24)->default('mobile');
            $table->text('internal_note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->index(['garage_id', 'status', 'requested_day']);
        });
        // Les réservations Web sont facultatives : aucun compte utilisateur à créer pour un devis.
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });

        Schema::create('garage_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('garage_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 40);
            $table->string('label', 255);
            $table->timestamps();
            $table->index(['garage_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('garage_events');
        Schema::dropIfExists('garage_invitations');
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['garage_id', 'status', 'requested_day']);
            $table->dropConstrainedForeignId('service_id');
            $table->dropColumn(['requested_time', 'source', 'internal_note', 'processed_at']);
            $table->foreignId('user_id')->nullable(false)->change();
        });
        Schema::dropIfExists('garage_services');
        Schema::table('garages', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'description', 'logo_url', 'opening_hours', 'speciality']);
        });
    }
};

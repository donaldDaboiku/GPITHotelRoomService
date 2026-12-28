<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->boolean('allow_overlapping_stays')->default(false);
        });

        Schema::create('hotel_stays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('stay_reference', 20)->unique();
            $table->string('status', 20)->default('active');
            $table->timestamp('checked_in_at');
            $table->timestamp('expected_checkout_at');
            $table->timestamp('checked_out_at')->nullable();
            $table->foreignId('checked_in_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['hotel_id', 'status']);
            $table->index(['room_id', 'status']);
        });

        Schema::create('stay_occupants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->restrictOnDelete();
            $table->foreignId('stay_id')->constrained('hotel_stays')->restrictOnDelete();
            $table->string('guest_reference', 20)->unique();
            $table->string('guest_name', 120);
            $table->string('contact_phone', 40)->nullable();
            $table->string('occupant_type', 20)->default('primary');
            $table->string('status', 20)->default('active');
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamps();
            $table->index(['stay_id', 'status']);
        });

        Schema::create('stay_guest_access_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->restrictOnDelete();
            $table->foreignId('stay_id')->constrained('hotel_stays')->restrictOnDelete();
            $table->foreignId('occupant_id')->constrained('stay_occupants')->restrictOnDelete();
            $table->char('code_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['occupant_id', 'revoked_at']);
        });

        Schema::table('guest_access_tokens', function (Blueprint $table) {
            $table->foreignId('stay_id')->nullable()->after('room_id')->constrained('hotel_stays')->restrictOnDelete();
            $table->foreignId('occupant_id')->nullable()->after('stay_id')->constrained('stay_occupants')->restrictOnDelete();
        });

        Schema::table('requests', function (Blueprint $table) {
            $table->foreignId('stay_id')->nullable()->after('room_id')->constrained('hotel_stays')->restrictOnDelete();
            $table->foreignId('occupant_id')->nullable()->after('stay_id')->constrained('stay_occupants')->restrictOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->restrictOnDelete();
            $table->foreignId('request_id')->constrained('requests')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('method', 32);
            $table->string('reference', 64)->nullable();
            $table->string('status', 20)->default('recorded');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['hotel_id', 'created_at']);
            $table->index(['request_id', 'status']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->restrictOnDelete();
            $table->foreignId('request_id')->constrained('requests')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('reference', 64)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');

        Schema::table('requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('occupant_id');
            $table->dropConstrainedForeignId('stay_id');
        });

        Schema::table('guest_access_tokens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('occupant_id');
            $table->dropConstrainedForeignId('stay_id');
        });

        Schema::dropIfExists('stay_guest_access_codes');
        Schema::dropIfExists('stay_occupants');
        Schema::dropIfExists('hotel_stays');

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn('allow_overlapping_stays');
        });
    }
};

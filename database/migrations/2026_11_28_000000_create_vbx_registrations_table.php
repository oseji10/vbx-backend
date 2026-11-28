<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vbx_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();

            $table->string('full_name');
            $table->string('email')->unique();
            $table->string('phone_number', 30);

            // Plain strings (validated in StoreVbxRegistrationRequest) so option
            // lists can change later without a schema migration.
            $table->string('gender', 30);
            $table->string('age_range', 30);
            $table->string('occupation', 60);
            $table->string('primary_interest', 80);
            $table->string('hear_about', 40);
            $table->text('expectations')->nullable();
            $table->string('photo_consent', 5);

            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vbx_registrations');
    }
};

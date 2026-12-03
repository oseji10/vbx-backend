<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Walk-in registrations at the venue: staff only collect name + phone (email optional),
 * so the questionnaire columns become nullable. Online sign-ups still require them
 * through StoreVbxRegistrationRequest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vbx_registrations', function (Blueprint $table) {
            $table->string('email')->nullable()->change(); // unique index stays; MySQL allows many NULLs
            $table->string('gender', 30)->nullable()->change();
            $table->string('age_range', 30)->nullable()->change();
            $table->string('occupation', 60)->nullable()->change();
            $table->string('primary_interest', 80)->nullable()->change();
            $table->string('hear_about', 40)->nullable()->change();
            $table->string('photo_consent', 5)->nullable()->change();
        });

        Schema::table('vbx_registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('vbx_registrations', 'source')) {
                $table->string('source', 20)->default('online')->after('photo_consent'); // online | walk_in
            }
            if (! Schema::hasColumn('vbx_registrations', 'registered_by')) {
                $table->unsignedBigInteger('registered_by')->nullable()->after('source'); // admin user id for walk-ins
            }
        });
    }

    public function down(): void
    {
        Schema::table('vbx_registrations', function (Blueprint $table) {
            $table->dropColumn(['source', 'registered_by']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Safe to re-run: MySQL can't roll back schema changes, so a half-finished
        // earlier run may already have added the column.

        // Private key for each attendee's "My VBX" page (ticket, connection cards, goal card).
        if (! Schema::hasColumn('vbx_registrations', 'access_token')) {
            Schema::table('vbx_registrations', function (Blueprint $table) {
                $table->string('access_token', 64)->nullable()->unique()->after('reference_number');
            });
        }

        DB::table('vbx_registrations')->whereNull('access_token')->eachById(function ($row) {
            DB::table('vbx_registrations')->where('id', $row->id)->update(['access_token' => Str::random(48)]);
        });

        if (Schema::hasTable('vbx_goal_cards')) {
            return;
        }

        Schema::create('vbx_goal_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vbx_registration_id')->unique()->constrained('vbx_registrations')->cascadeOnDelete();
            $table->string('word_for_year', 60)->nullable();
            $table->text('goal_1')->nullable();
            $table->text('goal_2')->nullable();
            $table->text('goal_3')->nullable();
            // {"Q1": {"onTrack": [1, 3], "note": "..."}, "Q2": {...}, ...}
            $table->json('quarterly_checkins')->nullable();
            $table->boolean('consent')->default(false);
            $table->string('signature')->nullable();
            $table->date('signed_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vbx_goal_cards');

        Schema::table('vbx_registrations', function (Blueprint $table) {
            $table->dropUnique(['access_token']);
            $table->dropColumn('access_token');
        });
    }
};

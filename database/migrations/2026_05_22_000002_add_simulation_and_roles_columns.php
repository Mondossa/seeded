<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('email');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->unsignedInteger('skill_rating')->default(50)->after('seed_position');
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->json('simulation_log')->nullable()->after('is_bye');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('skill_rating');
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn('simulation_log');
        });
    }
};

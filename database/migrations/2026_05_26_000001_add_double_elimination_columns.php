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
        Schema::table('matches', function (Blueprint $table) {
            $table->string('bracket_type')->default('winners')->after('status'); // winners, losers, grand_final
            $table->string('next_match_slot')->nullable()->after('next_match_id'); // home, away
            $table->uuid('losers_match_id')->nullable()->after('next_match_slot');
            $table->string('losers_match_slot')->nullable()->after('losers_match_id');

            // Add index on tournament_id first to satisfy foreign key requirement
            $table->index('tournament_id', 'matches_tournament_id_index');
        });

        Schema::table('matches', function (Blueprint $table) {
            // Drop existing unique key and add new one incorporating bracket_type
            $table->dropUnique('matches_tournament_id_round_match_number_unique');
            $table->unique(['tournament_id', 'bracket_type', 'round', 'match_number'], 'matches_tournament_bracket_round_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropUnique('matches_tournament_bracket_round_number_unique');
            $table->unique(['tournament_id', 'round', 'match_number'], 'matches_tournament_id_round_match_number_unique');
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->dropIndex('matches_tournament_id_index');
            $table->dropColumn(['bracket_type', 'next_match_slot', 'losers_match_id', 'losers_match_slot']);
        });
    }
};

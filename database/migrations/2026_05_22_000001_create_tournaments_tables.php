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
        Schema::create('tournaments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('format'); // e.g. single_elimination
            $table->unsignedInteger('participant_count');
            $table->string('status'); // draft, registration, bracket_generated, in_progress, completed
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1); // For optimistic locking/state tracing
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tournament_id')->constrained('tournaments')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('seed_position');
            $table->timestamps();

            $table->unique(['tournament_id', 'seed_position']);
        });

        Schema::create('matches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tournament_id')->constrained('tournaments')->cascadeOnDelete();
            $table->unsignedInteger('round');
            $table->unsignedInteger('match_number');
            $table->foreignUuid('home_participant_id')->nullable()->constrained('participants')->nullOnDelete();
            $table->foreignUuid('away_participant_id')->nullable()->constrained('participants')->nullOnDelete();
            $table->foreignUuid('winner_id')->nullable()->constrained('participants')->nullOnDelete();
            $table->unsignedInteger('home_score')->nullable();
            $table->unsignedInteger('away_score')->nullable();
            $table->string('status'); // pending, ready, completed
            $table->boolean('is_bye')->default(false);
            $table->uuid('next_match_id')->nullable();
            $table->timestamps();

            $table->unique(['tournament_id', 'round', 'match_number']);
            $table->index('next_match_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matches');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('tournaments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nickname');
            $table->string('avatar')->default('cat-1'); // visual only
            $table->unsignedInteger('score')->default(0);
            $table->string('session_token', 40)->nullable();
            $table->timestamps();

            $table->unique(['game_session_id', 'nickname']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_players');
    }
};

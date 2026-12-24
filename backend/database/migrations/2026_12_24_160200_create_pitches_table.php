<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pitches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sports_center_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('players_per_team');
            $table->boolean('is_indoor')->default(false);
            $table->decimal('price_per_hour', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pitches');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sports_centers', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('pitches', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('pitches', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('sports_centers', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};

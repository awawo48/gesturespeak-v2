<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 20);
            $table->unsignedInteger('score');
            $table->unsignedSmallInteger('popped_count');
            $table->unsignedSmallInteger('total_bubbles')->default(10);
            $table->unsignedSmallInteger('bounce_count')->default(0);
            $table->unsignedSmallInteger('swapped_count')->default(0);
            $table->unsignedSmallInteger('max_combo')->default(0);
            $table->unsignedTinyInteger('stars');
            $table->timestamps();
            $table->index(['student_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_attempts');
    }
};

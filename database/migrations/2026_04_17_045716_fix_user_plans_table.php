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
    Schema::dropIfExists('user_plans');

    Schema::create('user_plans', function (Blueprint $table) {
        $table->id();

        $table->foreignId('user_id')
            ->unique()
            ->constrained()
            ->cascadeOnDelete();

        $table->string('workout_split')->nullable();
        $table->json('breakfast')->nullable();
        $table->json('lunch')->nullable();
        $table->json('dinner')->nullable();
        $table->json('snack')->nullable();
        $table->text('coach_motivation')->nullable();
        $table->json('full_response')->nullable();
        $table->timestamps();
    });
   }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_plans');
    }
};

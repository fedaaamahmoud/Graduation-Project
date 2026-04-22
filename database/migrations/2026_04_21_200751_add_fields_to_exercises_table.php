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
    Schema::table('exercises', function (Blueprint $table) {

        if (!Schema::hasColumn('exercises', 'description')) {
            $table->text('description')->nullable();
        }

        if (!Schema::hasColumn('exercises', 'duration')) {
            $table->integer('duration')->nullable();
        }

        if (!Schema::hasColumn('exercises', 'sets')) {
            $table->integer('sets')->nullable();
        }

        if (!Schema::hasColumn('exercises', 'repetitions')) {
            $table->integer('repetitions')->nullable();
        }

        if (!Schema::hasColumn('exercises', 'instructions')) {
            $table->text('instructions')->nullable();
        }

        if (!Schema::hasColumn('exercises', 'image_url')) {
            $table->string('image_url')->nullable();
        }

        if (!Schema::hasColumn('exercises', 'video_url')) {
            $table->string('video_url')->nullable();
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            //
        });
    }
};

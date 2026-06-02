<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rater_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ratee_id')->constrained('users')->cascadeOnDelete();
            $table->tinyInteger('score')->unsigned()->comment('1-5 rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['rater_id', 'ratee_id']); // optional: one rating per pair
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};

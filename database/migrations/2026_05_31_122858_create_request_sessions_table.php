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
        Schema::create('request_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pengirim')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignId('id_penerima')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignId('id_skill')->constrained('skills', 'id')->cascadeOnDelete();
            $table->foreignId('id_status')->constrained('status_requests', 'id')->cascadeOnDelete();
            $table->text('pesan_tambahan')->nullable();
            $table->dateTime('waktu_pertemuan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_sessions');
    }
};

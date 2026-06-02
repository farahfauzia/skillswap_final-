<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('status_requests', function (Blueprint $table) {
            $table->id();
            $table->string('nama_status')->unique();
            $table->timestamps();
        });

        DB::table('status_requests')->insert([
            ['id' => 1, 'nama_status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nama_status' => 'accepted', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nama_status' => 'rejected', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_requests');
    }
};

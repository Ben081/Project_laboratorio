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
        Schema::create('externos', function (Blueprint $table) {
            $table->id();
             $table->foreignId('id_user')->constrained('users')->onDelete('cascade');

            $table->string('tipo')->nullable();//si esque es bachiller; titulo;etc
            $table->string('cargo')->nullable();
            $table->string('institucion')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('externos');
    }
};

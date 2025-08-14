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
        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users')->onDelete('cascade');
            $table->foreignId('id_codigoqr')->constrained('codigoqrs')->onDelete('cascade');

            $table->timestamp('marcado'); // momento en el que se registre
            $table->tinyInteger('tipo_marcado')->comment('1=entrada, 2=salida');
            $table->tinyInteger('estado')->default(1)->comment('1=válido, 2=inválido');

            /* $table->integer('rol') */;//full time; medio tiempo,voluntario
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asistencias');
    }
};

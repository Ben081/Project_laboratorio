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
        Schema::create('codigoqrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_encargado')->constrained('users')->onDelete('cascade');

            $table->string('token')->unique();
            $table->timestamp('generado_at'); // Cuándo se generó
            $table->timestamp('expira_at'); // Cuándo expira
            $table->integer('duracion_minutos')->default(60); // Duración configurable
            $table->boolean('activo')->default(true); // Si el QR está activo
            $table->integer('tipo_qr')->comment('1=entrada, 2=salida');//entrada o salida
            $table->text('qr_svg')->nullable();


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('codigoqrs');
    }
};

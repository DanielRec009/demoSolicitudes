<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contacto_id')->constrained('contactos')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();

            // Datos originales
            $table->string('canal')->default('formulario'); // formulario, api, correo
            $table->string('asunto')->nullable();
            $table->text('mensaje');

            // Resultado del análisis
            $table->text('resumen')->nullable();
            $table->string('tipo_contacto')->nullable();
            $table->string('prioridad')->default('media');    // alta, media, baja
            $table->string('sentimiento')->default('neutral'); // positivo, neutral, negativo
            $table->json('datos_extraidos')->nullable();
            $table->text('borrador_respuesta')->nullable();
            $table->string('procesado_por')->default('reglas'); // ia, reglas

            // Seguimiento
            $table->string('estado')->default('nueva'); // nueva, en_proceso, respondida
            $table->timestamp('respondida_at')->nullable();
            $table->timestamps();

            $table->index(['estado', 'prioridad']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes');
    }
};

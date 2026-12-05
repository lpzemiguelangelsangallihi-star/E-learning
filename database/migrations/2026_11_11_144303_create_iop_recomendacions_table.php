<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    

public function up(): void
{
    Schema::create('iop_recomendaciones', function (Blueprint $table) {
        $table->id();

        $table->foreignId('estudiante_id')
            ->constrained('users')
            ->restrictOnDelete();

        $table->integer('leccion_id');

        $table->foreign('leccion_id')
            ->references('id')
            ->on('lecciones')
            ->restrictOnDelete();

        $table->foreignId('modelo_decision_id')
            ->constrained('iop_modelos_decision')
            ->restrictOnDelete();

        $table->decimal('calificacion_inicial', 5, 2);

        $table->string('alternativa_recomendada', 30);

        $table->decimal('valor_maximin', 10, 2);

        $table->json('minimos');

        $table->json('matriz_utilizada');

        $table->timestamps();

        $table->index(['estudiante_id', 'leccion_id']);
    });
}

    public function down(): void
    {
        Schema::dropIfExists('iop_recomendaciones');
    }
};

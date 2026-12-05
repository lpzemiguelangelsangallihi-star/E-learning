<?php

use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Materia;

require_once __DIR__.'/../../Support/EvaluacionHelpers.php';

it('prioriza la materia del estudiante antes de limitar los cursos recomendados', function () {
    $esc = evalEscenario();
    $materia = Materia::create(['nombre' => 'Matemáticas', 'estado' => 'activo']);
    $esc->curso->update(['materia_id' => $materia->id]);
    $otro = evalUsuario('estudiante');

    for ($i = 1; $i <= 9; $i++) {
        $curso = Curso::create([
            'profesor_id' => $esc->profesor->id,
            'titulo' => "Curso popular $i",
            'estado' => 'publicado',
        ]);
        Inscripcion::create(['curso_id' => $curso->id, 'estudiante_id' => $otro->id, 'estado' => 'activo']);
    }

    Curso::create([
        'profesor_id' => $esc->profesor->id,
        'materia_id' => $materia->id,
        'titulo' => 'Curso de la misma materia',
        'estado' => 'publicado',
    ]);

    $this->actingAs($esc->estudiante)
        ->get(route('student.recommendations.index'))
        ->assertOk()
        ->assertSeeInOrder(['Curso de la misma materia', 'Porque estudias Matemáticas', 'Curso popular 1'])
        ->assertDontSee('Curso popular 9')
        ->assertDontSee($esc->curso->titulo);
});

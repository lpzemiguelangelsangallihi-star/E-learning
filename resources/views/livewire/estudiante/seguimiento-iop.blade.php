<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500">{{ $leccion->titulo }}</p>

        <x-ui.button :href="route('student.lessons.show', [$leccion->modulo->curso, $leccion])" variant="secondary"
            icon="fa-solid fa-arrow-left" class="w-full shrink-0 sm:w-auto">
            Volver al tema
        </x-ui.button>
    </div>

    @if (!$seguimiento)
        <x-ui.card>
            <x-ui.empty
                icon="fa-solid fa-chart-line"
                title="Comienza tu aprendizaje adaptativo"
                text="Completa el examen diagnóstico en las evaluaciones del tema cuando tu profesor lo publique. El resultado permitirá recomendarte una actividad de refuerzo."
            />
        </x-ui.card>
    @else
        <div class="grid gap-4 [overflow-wrap:anywhere] md:grid-cols-2">
            <x-ui.stat-card title="Recomendación Maximin"
                :value="ucfirst($recomendacion?->alternativa_recomendada ?? 'No disponible')"
                icon="fa-solid fa-lightbulb" :description="'Valor Maximin: ' . ($recomendacion?->valor_maximin ?? '—')" />
            <x-ui.stat-card title="Estado actual" :value="\App\Support\EstadosIOP::nombre($seguimiento->estado_actual)"
                icon="fa-solid fa-chart-line"
                :description="'Última calificación: ' . ($seguimiento->ultima_calificacion ?? '—') . ' · Ciclo actual: ' . $seguimiento->ciclo_actual" />
        </div>

        <x-ui.card>
            <details>
                <summary class="cursor-pointer font-semibold text-gray-900">
                    ¿Qué significan los estados S1, S2, S3 y S4?
                </summary>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <strong>S1 — Refuerzo inicial</strong>
                        <p class="mt-1 text-sm text-gray-600">
                            Calificación entre 0 y 50.
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <strong>S2 — En desarrollo</strong>
                        <p class="mt-1 text-sm text-gray-600">
                            Calificación mayor que 50
                            y menor que 70.
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <strong>S3 — Rendimiento satisfactorio</strong>
                        <p class="mt-1 text-sm text-gray-600">
                            Calificación entre 70 y 100,
                            sin consolidación todavía.
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <strong>S4 — Aprendizaje consolidado</strong>
                        <p class="mt-1 text-sm text-gray-600">
                            Dos evaluaciones reales consecutivas
                            con nota mínima de 70 y sus
                            refuerzos previamente aprobados.
                        </p>
                    </div>
                </div>
            </details>
        </x-ui.card>
        @if ($seguimiento && $cicloRefuerzo)
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <p class="text-sm font-semibold text-blue-900">
                    Ciclo de refuerzo
                    {{ $cicloRefuerzo->ciclo }}
                </p>
                <p class="mt-1 text-sm text-blue-700">
                    @if ($cicloRefuerzo->ciclo === 0)
                        Actividad recomendada después
                        de tu diagnóstico inicial.
                    @else
                        Nueva actividad recomendada
                        según tu última evaluación.
                    @endif
                </p>
            </div>
        @endif
        {{-- GUÍA DEL SIGUIENTE PASO --}}
        @php
            $estadoAsignacion = $asignacion?->estado;
            $mensajeSiguientePaso = match (true) {
                $seguimiento->estado_actual === 'S4' =>
                    'Has alcanzado el estado de aprendizaje consolidado. Puedes consultar tu historial académico.',
                !$cicloRefuerzo || !$asignacion =>
                    'Tu ciclo actual no tiene una actividad disponible. Comunícate con tu profesor.',
                $estadoAsignacion === 'asignado' =>
                    'Lee las instrucciones, resuelve el ejercicio y envía tu respuesta.',
                $estadoAsignacion === 'requiere_correccion' =>
                    'Revisa las observaciones del profesor, corrige tu respuesta y vuelve a enviarla.',
                $estadoAsignacion === 'en_revision' =>
                    'Tu ejercicio fue entregado. Espera la revisión de tu profesor.',
                $estadoAsignacion === 'completado' =>
                    'Tu ejercicio fue aprobado. El siguiente paso es realizar la evaluación IOP de refuerzo correspondiente a esta lección.',
                default =>
                    'Consulta el estado de tu actividad con tu profesor.',
            };
        @endphp
        <x-ui.alert type="info">
            <h2 class="font-semibold">Tu siguiente paso</h2>
            <p class="mt-1">{{ $mensajeSiguientePaso }}</p>
        </x-ui.alert>
        {{-- EJERCICIO DE REFUERZO ASIGNADO --}}
        <x-ui.card>
            <h2 class="mb-4 text-base font-bold text-slate-800">
                Ejercicio de refuerzo asignado
            </h2>
            @if ($asignacion && $ejercicio)
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-lg font-bold text-gray-900">
                            {{ $ejercicio->titulo }}
                        </h3>
                        <x-ui.badge type="primary">
                            {{ ucfirst(str_replace('_', ' ', $asignacion->estado)) }}
                        </x-ui.badge>
                    </div>
                    {{-- TIPO DE REFUERZO --}}
                    <div class="mt-3">
                        <p class="text-sm text-gray-500">
                            Tipo de refuerzo
                        </p>
                        <p class="font-medium">
                            {{ ucfirst($ejercicio->tipo) }}
                        </p>
                    </div>
                    {{-- DESCRIPCIÓN --}}
                    <div class="mt-4">
                        <p class="text-sm font-semibold">
                            Descripción
                        </p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-700">
                            {{ $ejercicio->descripcion }}
                        </p>
                    </div>
                    {{-- INSTRUCCIONES --}}
                    <div class="mt-4">
                        <p class="text-sm font-semibold">
                            Instrucciones
                        </p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-700">
                            {{ $ejercicio->instrucciones }}
                        </p>
                    </div>
                    {{-- RECURSO EDUCATIVO --}}
                    @if ($ejercicio->url_recurso)
                        <div class="mt-4">
                            <x-ui.button :href="$ejercicio->url_recurso" target="_blank" rel="noopener noreferrer"
                                variant="secondary" icon="fa-solid fa-up-right-from-square">
                                Abrir recurso educativo
                            </x-ui.button>
                        </div>
                    @endif
                    {{-- ENTREGA DEL EJERCICIO --}}
                    <div class="mt-6 border-t pt-5">
                        <h4 class="mb-3 text-base font-semibold text-gray-900">
                            Mi respuesta
                        </h4>
                        {{-- MENSAJE DE ÉXITO --}}
                        @if (session()->has('mensaje_refuerzo'))
                            <div class="mb-4 rounded-xl border border-green-100 bg-green-50 p-3 text-sm text-green-800">
                                {{ session('mensaje_refuerzo') }}
                            </div>
                        @endif
                        {{-- FORMULARIO DE ENTREGA --}}
                        @if (in_array(
                            $asignacion->estado,
                            ['asignado', 'requiere_correccion'],
                            true
                        ))
                            {{-- RETROALIMENTACIÓN DEL PROFESOR --}}
                            @if ($asignacion->estado === 'requiere_correccion')
                                <div class="mb-4 rounded-xl border border-amber-100 bg-amber-50 p-4">
                                    <p class="font-semibold text-amber-900">
                                        El profesor solicitó una corrección
                                    </p>
                                    <p class="mt-2 whitespace-pre-line text-sm text-amber-800">
                                        {{ $asignacion->retroalimentacion }}
                                    </p>
                                </div>
                                @if ($asignacion->respuesta_estudiante)
                                    <div class="mb-4">
                                        <p class="text-sm font-semibold text-gray-700">
                                            Respuesta anterior
                                        </p>
                                        <p class="mt-2 whitespace-pre-line text-sm text-gray-600">
                                            {{ $asignacion->respuesta_estudiante }}
                                        </p>
                                    </div>
                                @endif
                            @endif
                            <form wire:submit="entregarRefuerzo" class="space-y-4">
                                <div>
                                    <label for="respuesta-refuerzo" class="block text-sm font-medium text-slate-700">
                                        Escribe tu solución
                                    </label>
                                    <textarea
                                        id="respuesta-refuerzo"
                                        wire:model="respuesta"
                                        rows="6"
                                        maxlength="10000"
                                        class="mt-2 block w-full rounded-lg border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]"
                                        placeholder="Explica cómo resolviste el ejercicio..."
                                    ></textarea>
                                    @error('respuesta')
                                        <p class="mt-2 text-sm text-red-600">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                    @error('asignacion')
                                        <p class="mt-2 text-sm text-red-600">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="entregarRefuerzo"
                                    icon="fa-solid fa-paper-plane">
                                    <span wire:loading.remove wire:target="entregarRefuerzo">
                                        {{ $asignacion->estado === 'requiere_correccion'
                                            ? 'Enviar corrección'
                                            : 'Enviar para revisión' }}
                                    </span>
                                    <span wire:loading wire:target="entregarRefuerzo">
                                        Enviando...
                                    </span>
                                </x-ui.button>
                            </form>
                        {{-- EJERCICIO EN REVISIÓN --}}
                        @elseif ($asignacion->estado === 'en_revision')
                            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                                <p class="font-semibold text-blue-900">
                                    Tu ejercicio está en revisión
                                </p>
                                <p class="mt-1 text-sm text-blue-800">
                                    Tu respuesta fue recibida y está pendiente
                                    de verificación por parte del profesor.
                                </p>
                            </div>
                            <div class="mt-4">
                                <p class="text-sm font-semibold">
                                    Respuesta entregada
                                </p>
                                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">
                                    {{ $asignacion->respuesta_estudiante }}
                                </p>
                                @if ($asignacion->entregado_en)
                                    <p class="mt-2 text-xs text-gray-500">
                                        Entregado el:
                                        {{ $asignacion->entregado_en->format('d/m/Y H:i') }}
                                    </p>
                                @endif
                            </div>
                        {{-- EJERCICIO COMPLETADO --}}
                        @elseif ($asignacion->estado === 'completado')
                            <div class="rounded-xl border border-green-100 bg-green-50 p-4">
                                <p class="font-semibold text-green-900">
                                    Ejercicio completado
                                </p>
                                <p class="mt-1 text-sm text-green-800">
                                    Tu actividad fue verificada
                                    satisfactoriamente por el profesor.
                                </p>
                                @if ($asignacion->retroalimentacion)
                                    <div class="mt-3">
                                        <p class="text-sm font-semibold text-green-900">
                                            Retroalimentación del profesor
                                        </p>
                                        <p class="mt-1 whitespace-pre-line text-sm text-green-800">
                                            {{ $asignacion->retroalimentacion }}
                                        </p>
                                    </div>
                                @endif
                                @if ($asignacion->completado_en)
                                    <p class="mt-3 text-xs text-green-800">
                                        Completado el:
                                        {{ $asignacion->completado_en->format('d/m/Y H:i') }}
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>
                    {{-- FECHA DE ASIGNACIÓN --}}
                    <div class="mt-5 border-t pt-3 text-xs text-gray-500">
                        Asignado el:
                        {{ $asignacion->asignado_en?->format('d/m/Y H:i')
                            ?? 'Fecha no disponible' }}
                    </div>
                </div>
            @elseif ($recomendacion)
                <div class="rounded-lg bg-yellow-50 p-4">
                    <p class="text-sm text-yellow-800">
                        Tienes una recomendación Maximin,
                        pero todavía no se ha registrado
                        un ejercicio de refuerzo para ella.
                    </p>
                </div>
            @else
                <p class="text-sm text-gray-500">
                    No existe una recomendación disponible.
                </p>
            @endif
        </x-ui.card>
        {{-- HISTORIAL COMPLETO DE REFUERZOS IOP --}}
        <x-ui.card>
            <h2 class="text-base font-bold text-slate-800">
                Historial de refuerzos adaptativos
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Consulta las recomendaciones Maximin,
                los ejercicios y los resultados
                de cada ciclo de aprendizaje.
            </p>
            <div class="mt-5 space-y-4">
                @forelse ($historialRefuerzos as $ciclo)
                    @php
                        $rec = $ciclo->recomendacion;
                        $actividad = $rec?->asignacionRefuerzo;
                        $ejercicioHistorico = $actividad?->ejercicio;
                        // La evaluación del ciclo siguiente
                        // mide el refuerzo del ciclo actual.
                        $evaluacion = $evaluacionesPorCiclo->get(
                            (int) $ciclo->ciclo
                        );
                        $esActual = (
                            $seguimiento->activo &&
                            (int) $seguimiento->ciclo_actual
                                === (int) $ciclo->ciclo
                        );
                        $estadoActividad = $actividad?->estado
                            ?? 'sin_asignacion';
                    @endphp
                    <div wire:key="iop-historial-{{ $ciclo->id }}"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-gray-900">
                                    Ciclo {{ $ciclo->ciclo }}
                                    @if ((int) $ciclo->ciclo === 0)
                                        — Diagnóstico
                                    @else
                                        — Refuerzo adaptativo
                                    @endif
                                </h3>
                                <p class="mt-1 text-xs text-gray-500">
                                    Registrado:
                                    {{ $ciclo->created_at?->format('d/m/Y H:i')
                                        ?? 'Sin fecha' }}
                                </p>
                            </div>
                            @if ($esActual)
                                <x-ui.badge type="primary">Ciclo actual</x-ui.badge>
                            @endif
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                <p class="text-xs text-gray-500">
                                    Recomendación Maximin
                                </p>
                                <p class="mt-1 font-semibold text-gray-900">
                                    {{ ucfirst(
                                        $rec?->alternativa_recomendada
                                            ?? 'No disponible'
                                    ) }}
                                </p>
                                <p class="mt-1 text-xs text-gray-600">
                                    Nota de referencia:
                                    {{ $rec?->calificacion_inicial ?? '-' }}
                                </p>
                                <p class="text-xs text-gray-600">
                                    Valor Maximin:
                                    {{ $rec?->valor_maximin ?? '-' }}
                                </p>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                <p class="text-xs text-gray-500">
                                    Ejercicio asignado
                                </p>
                                <p class="mt-1 font-semibold text-gray-900">
                                    {{ $ejercicioHistorico?->titulo
                                        ?? 'Sin ejercicio' }}
                                </p>
                                <p class="mt-1 text-xs text-gray-600">
                                    Tipo:
                                    {{ ucfirst(
                                        $ejercicioHistorico?->tipo ?? '-'
                                    ) }}
                                </p>
                                <p class="text-xs text-gray-600">
                                    Estado:
                                    {{ ucfirst(
                                        str_replace('_', ' ', $estadoActividad)
                                    ) }}
                                </p>
                            </div>
                        </div>
                        {{-- JUSTIFICACIÓN MATEMÁTICA MAXIMIN --}}
                        @if ($rec && is_array($rec->matriz_utilizada))
                            <details class="mt-4 rounded-lg border border-gray-200 bg-white p-4">
                                <summary class="cursor-pointer font-semibold text-gray-900">
                                    Ver decisión matemática Maximin
                                </summary>
                                <p class="mt-3 text-sm text-gray-600">
                                    Esta es la matriz de utilidades
                                    utilizada cuando se generó
                                    la recomendación de este ciclo.
                                </p>
                                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-100">
                                    <table class="w-full text-left text-sm text-slate-700">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-3">
                                                    Alternativa
                                                </th>
                                                <th class="px-4 py-3">
                                                    E1
                                                </th>
                                                <th class="px-4 py-3">
                                                    E2
                                                </th>
                                                <th class="px-4 py-3">
                                                    E3
                                                </th>
                                                <th class="px-4 py-3">
                                                    Mínimo
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach (
                                                ['teorico', 'practico', 'visual']
                                                as $alternativa
                                            )
                                                @php
                                                    $valores = $rec
                                                        ->matriz_utilizada[$alternativa]
                                                        ?? [];
                                                    $minimo = $rec
                                                        ->minimos[$alternativa]
                                                        ?? null;
                                                    $esElegida =
                                                        $rec->alternativa_recomendada
                                                        === $alternativa;
                                                @endphp
                                                <tr class="border-b {{ $esElegida ? 'bg-blue-50' : '' }}">
                                                    <td class="p-3 font-medium">
                                                        {{ ucfirst($alternativa) }}
                                                    </td>
                                                    @for ($i = 0; $i < 3; $i++)
                                                        <td class="px-4 py-3">
                                                            {{ $valores[$i] ?? '-' }}
                                                        </td>
                                                    @endfor
                                                    <td class="p-3 font-semibold">
                                                        {{ $minimo ?? '-' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-4 rounded-xl border border-blue-100 bg-blue-50 p-4">
                                    <p class="text-sm font-semibold text-blue-900">
                                        Decisión del algoritmo
                                    </p>
                                    <p class="mt-2 text-sm text-blue-800">
                                        Alternativa seleccionada:
                                        <strong>
                                            {{ ucfirst(
                                                $rec->alternativa_recomendada
                                            ) }}
                                        </strong>
                                    </p>
                                    <p class="mt-1 text-sm text-blue-800">
                                        Valor Maximin:
                                        <strong>
                                            {{ $rec->valor_maximin }}
                                        </strong>
                                    </p>
                                    <p class="mt-3 text-xs text-blue-700">
                                        Se seleccionó la alternativa
                                        cuyo valor mínimo es el mayor
                                        entre las opciones disponibles.
                                    </p>
                                </div>
                            </details>
                        @endif
                         @if ($actividad)
                            <div class="mt-4 text-sm text-gray-700">
                                @if ($actividad->entregado_en)
                                    <p>
                                        <span class="font-medium">
                                            Entregado:
                                        </span>
                                        {{ $actividad->entregado_en
                                            ->format('d/m/Y H:i') }}
                                    </p>
                                @endif
                                @if ($actividad->completado_en)
                                    <p class="mt-1">
                                        <span class="font-medium">
                                            Aprobado:
                                        </span>
                                        {{ $actividad->completado_en
                                            ->format('d/m/Y H:i') }}
                                    </p>
                                @endif
                                @if ($actividad->retroalimentacion)
                                    <div class="mt-3 rounded-xl border border-amber-100 bg-amber-50 p-3">
                                        <p class="font-semibold text-amber-900">
                                            Retroalimentación docente
                                        </p>
                                        <p class="mt-1 whitespace-pre-line text-amber-800">
                                            {{ $actividad->retroalimentacion }}
                                        </p>
                                    </div>
                                @endif
                                @if ($actividad->respuesta_estudiante)
                                    <details class="mt-3 rounded-md border p-3">
                                        <summary class="cursor-pointer font-medium">
                                            Ver mi respuesta
                                        </summary>
                                        <p class="mt-3 whitespace-pre-line break-words text-gray-700">
                                            {{ $actividad->respuesta_estudiante }}
                                        </p>
                                        </details>
                                @endif
                            </div>
                        @endif
                        <div class="mt-4 border-t pt-3">
                            @if ($evaluacion)
                                <p class="text-sm font-medium text-gray-900">
                                    Evaluación posterior al refuerzo
                                </p>
                                <p class="mt-1 text-sm text-gray-700">
                                    Calificación:
                                    <span class="font-semibold">
                                        {{ $evaluacion->calificacion_nueva }}
                                    </span>
                                </p>
                                <p class="mt-1 text-sm text-gray-700">
                                    Evolución:
                                    {{ $evaluacion->estado_anterior }}
                                    →
                                    {{ $evaluacion->estado_siguiente }}
                                </p>
                            @elseif ($esActual)
                                <p class="text-sm text-blue-700">
                                    Ciclo vigente. Todavía no existe
                                    una evaluación posterior registrada.
                                </p>
                            @else
                                <p class="text-sm text-gray-500">
                                    No se encontró una evaluación
                                    posterior asociada a este ciclo.
                                </p>
                            @endif
                        </div>
                    </div>
                @empty
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <p class="text-sm text-gray-600">
                            Todavía no existe un historial de
                            ciclos de refuerzo para esta lección.
                        </p>
                    </div>
                @endforelse
            </div>
        </x-ui.card>
        {{-- HISTORIAL DE TRANSICIONES --}}
        <x-ui.card>
            <h2 class="mb-4 text-base font-bold text-slate-800">
                Historial de transiciones
            </h2>
            <div class="overflow-x-auto rounded-xl border border-slate-100">
                <table class="w-full text-left text-sm text-slate-700">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Ciclo</th>
                            <th class="px-4 py-3">Anterior</th>
                            <th class="px-4 py-3">Siguiente</th>
                            <th class="px-4 py-3">Nota</th>
                            <th class="px-4 py-3">Origen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (
                            $seguimiento->transiciones as $transicion
                        )
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    {{ $transicion->ciclo }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $transicion->estado_anterior }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ \App\Support\EstadosIOP::nombre($transicion->estado_siguiente) }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $transicion->calificacion_nueva }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ ucfirst($transicion->origen) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"
                    class="p-3 text-gray-500">
                                    No hay transiciones registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
        <livewire:estudiante.proyeccion-markov :leccion-id="$leccionId" lazy="on-load" />
    @endif
</div>

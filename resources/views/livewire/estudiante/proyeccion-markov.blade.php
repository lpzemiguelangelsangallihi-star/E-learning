<x-ui.card>
    <h2 class="text-base font-bold text-slate-800">
        Proyección de Markov
    </h2>
    @if ($usaMatrizReal)
        <div class="mt-3 rounded-xl border border-green-200 bg-green-50 p-4">
            <p class="font-semibold text-green-900">
                Proyección basada en datos reales
            </p>
            <p class="mt-1 text-sm text-green-800">
                Matriz Markov estimada a partir de
                transiciones académicas registradas
                en esta lección.
                Versión:
                {{ $matrizReal->version }}.
            </p>
            <p class="mt-2 text-xs text-green-800">
                Es una estimación estadística,
                no una garantía del rendimiento futuro.
            </p>
        </div>
    @else
        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
            <p class="font-semibold text-amber-900">
                Simulación matemática
            </p>
            <p class="mt-1 text-sm text-amber-800">
                La proyección utiliza una matriz
                de ejemplo. No representa una
                predicción basada en evaluaciones
                reales de esta lección.
            </p>
        </div>
    @endif
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <label for="ciclos-markov" class="text-sm font-medium">
            Ciclos adicionales
        </label>
        <select
            id="ciclos-markov"
            wire:model.live="ciclos"
            wire:loading.attr="disabled"
            wire:target="ciclos"
            class="rounded-lg border-slate-300 bg-white py-2 pl-3 pr-8 text-sm focus:border-[#2563EB] focus:ring-[#2563EB] disabled:opacity-60"
        >
            @for ($n = 1; $n <= 10; $n++)
                <option value="{{ $n }}">
                    {{ $n }}
                </option>
            @endfor
        </select>
        <p wire:loading.delay wire:target="ciclos" role="status" class="text-sm text-slate-500">
            Actualizando proyección…
        </p>
    </div>
    @if ($proyeccion)
        <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ($proyeccion as $indice => $probabilidad)
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 text-center">
                    <p class="text-sm text-gray-500">
                        S{{ $indice + 1 }}
                    </p>
                    <p class="text-xl font-bold text-slate-900">
                        {{ number_format(
                            $probabilidad * 100,
                            2
                        ) }}%
                    </p>
                </div>
            @endforeach
        </div>
    @endif
    <div class="mt-5 rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm">
        @if (!$matrizReal)
            <p class="font-semibold text-gray-700">
                Matriz real no disponible
            </p>
            <p class="mt-1 text-gray-600">
                Todavía no se ha generado una matriz
                estadística para esta lección.
            </p>
        @elseif (!$matrizActualizada)
            <p class="font-semibold text-amber-800">
                Matriz pendiente de actualización
            </p>
            <p class="mt-1 text-gray-600">
                Se registraron nuevas evaluaciones desde
                el último cálculo. Se utiliza únicamente
                la simulación matemática hasta actualizar
                la matriz.
            </p>
        @elseif (!$matrizReal->completa)
            <p class="font-semibold text-amber-800">
                Observaciones insuficientes
            </p>
            <p class="mt-1 text-gray-600">
                La matriz real existe, pero aún no tiene
                suficientes observaciones para estimar
                todas las transiciones.
            </p>
        @else
            <p class="font-semibold text-green-800">
                Matriz real disponible y actualizada
            </p>
            <p class="mt-1 text-gray-600">
                Versión {{ $matrizReal->version }}.
                Calculada el
                {{ $matrizReal->fecha_calculo?->format('d/m/Y H:i') }}.
            </p>
        @endif
    </div>
    <p class="mt-1 text-gray-600">
        Las estimaciones reales se habilitarán
        cuando existan suficientes transiciones
        académicas verificadas.
    </p>
</x-ui.card>

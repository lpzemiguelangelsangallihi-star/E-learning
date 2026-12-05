<x-student-layout
    title="Recomendaciones"
    description="Cursos que podrían interesarte."
>

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500">Pídele al profesor el código del curso para inscribirte.</p>

        <x-ui.button :href="route('student.courses.join')" icon="fa-solid fa-key" class="w-full shrink-0 sm:w-auto">
            Inscribirme con código
        </x-ui.button>
    </div>

    @if ($cursos->isEmpty())
        <x-ui.card>
            <x-ui.empty
                icon="fa-solid fa-lightbulb"
                title="Por ahora no tenemos recomendaciones"
                text="Cuando haya más cursos publicados los verás aquí."
            />
        </x-ui.card>
    @else
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($cursos as $curso)
                <x-student.course-card :curso="$curso" :motivo="$curso->motivo" />
            @endforeach
        </div>
    @endif

</x-student-layout>

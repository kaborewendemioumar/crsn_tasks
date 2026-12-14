<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                Progression : {{ $assignment->task->titre }}
            </h2>
            <a href="{{ route('task-assignments.my-progression') }}" class="text-sm font-medium text-green-700 hover:text-green-900">
                Retour à mes tâches
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <section class="rounded-xl bg-white p-6 shadow dark:bg-gray-800">
                <div class="mb-3 flex items-center justify-between gap-4">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Avancement de cette tâche</h3>
                    <span class="text-lg font-bold text-green-800 dark:text-green-300">{{ $pourcentage }}%</span>
                </div>
                <div
                    role="progressbar"
                    aria-label="Progression de {{ $assignment->task->titre }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $pourcentage }}"
                    style="height:1rem;overflow:hidden;border-radius:9999px;background-color:#e5e7eb;"
                >
                    <div style="width: {{ $pourcentage }}%;height:100%;border-radius:9999px;background-color:#16a34a;"></div>
                </div>
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                    {{ $livrablesValides }} / {{ $livrablesPrevus }} livrables validés
                    @if($livrablesPrevus === 0)
                        — aucun livrable prévu
                    @endif
                </p>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    Les fichiers PDF, Word, Excel et les commentaires simples sont pris en compte lorsqu'ils sont validés.
                </p>
            </section>
        </div>
    </div>
</x-app-layout>

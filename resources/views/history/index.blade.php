<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
            Historique
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto grid max-w-7xl gap-4 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <a href="{{ route('livrables.history') }}"
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-green-600 dark:border-gray-700 dark:bg-gray-800">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Historique de livrables</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    Consulter les versions soumises et leur statut.
                </p>
            </a>

            <a href="{{ route('task-assignments.history') }}"
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-green-600 dark:border-gray-700 dark:bg-gray-800">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Historique des affectations</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    Consulter les tâches affectées, retirées ou réattribuées.
                </p>
            </a>
        </div>
    </div>
</x-app-layout>

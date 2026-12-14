<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                Historique des affectations
            </h2>
            <a href="{{ route('history.index') }}" class="text-sm font-medium text-green-700 hover:text-green-900">
                Retour à Historique
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if($histories->isEmpty())
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900">
                    Aucune affectation dans l'historique.
                </div>
            @else
                <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="p-3">Date de fin d’exécution</th>
                                <th class="p-3">Affectation</th>
                                <th class="p-3">Date d’affectation</th>
                                <th class="p-3">Tâche</th>
                                <th class="p-3">Utilisateur concerné</th>
                                <th class="p-3">Effectué par</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($histories as $history)
                                <tr class="border-b border-gray-100 align-top dark:border-gray-700">
                                    <td class="whitespace-nowrap p-3">{{ $history->date_fin_execution?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="whitespace-nowrap p-3">
                                        {{ $history->assignment_number ? 'Affectation '.$history->assignment_number : '—' }}
                                    </td>
                                    <td class="whitespace-nowrap p-3">
                                        {{ $history->assignment_date?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="p-3">
                                        @if($history->previous_task_title && $history->previous_task_title !== $history->task_title)
                                            {{ $history->previous_task_title }} → {{ $history->task_title }}
                                        @else
                                            {{ $history->task_title }}
                                        @endif
                                    </td>
                                    <td class="p-3">
                                        @if($history->previous_user_name && $history->previous_user_name !== $history->user_name)
                                            {{ $history->previous_user_name }} → {{ $history->user_name }}
                                        @else
                                            {{ $history->user_name }}
                                        @endif
                                    </td>
                                    <td class="p-3">{{ $history->actor_name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $histories->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

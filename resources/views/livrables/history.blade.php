<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                Historique des livrables
            </h2>
            <a href="{{ route('history.index') }}" class="text-sm font-medium text-green-700 hover:text-green-900">
                Retour à Historique
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
                Chaque version soumise est conservée, y compris les versions rejetées et les versions corrigées.
            </p>

            @if($versions->isEmpty())
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900">
                    Aucun livrable dans l'historique.
                </div>
            @else
                <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="p-3">Tâche</th>
                                @if(auth()->user()->role !== 'utilisateur')
                                    <th class="p-3">Utilisateur</th>
                                @endif
                                <th class="p-3">Version</th>
                                <th class="p-3">Type et contenu</th>
                                <th class="p-3">Statut</th>
                                <th class="p-3">Date de validation / rejet</th>
                                <th class="p-3">Date de soumission</th>
                                <th class="p-3">Téléchargement</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($versions as $version)
                                <tr class="border-b border-gray-100 align-top dark:border-gray-700">
                                    <td class="p-3">{{ $version->livrable->task->titre }}</td>
                                    @if(auth()->user()->role !== 'utilisateur')
                                        <td class="p-3">{{ $version->livrable->user->name }}</td>
                                    @endif
                                    <td class="p-3">Version {{ $version->version }}</td>
                                    <td class="max-w-md p-3">
                                        @if($version->type_livrable === 'commentaire')
                                            <span class="font-medium">Commentaire</span>
                                            <p class="mt-1 whitespace-pre-line">{{ $version->commentaire }}</p>
                                        @else
                                            <span class="font-medium">Fichier</span>
                                            <p class="mt-1">{{ $version->fichier }}</p>
                                        @endif
                                    </td>
                                    <td class="p-3">{{ $version->statut }}</td>
                                    <td class="whitespace-nowrap p-3">{{ $version->date_validation_rejet?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="p-3">{{ $version->date_soumission?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="p-3">
                                        <a
                                            href="{{ route('livrables.history.download', $version) }}"
                                            class="inline-flex items-center rounded-md bg-blue-700 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800"
                                        >
                                            Télécharger
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $versions->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

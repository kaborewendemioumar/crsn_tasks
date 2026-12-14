<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
            Ma progression
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @if($assignments->isEmpty())
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900">
                    Aucune tâche ne vous est affectée pour le moment.
                </div>
            @else
                <div class="table-responsive overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="p-3">Tâche</th>
                                <th class="p-3">Livrables prévus</th>
                                <th class="p-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assignments as $assignment)
                                <tr class="border-b border-gray-100 dark:border-gray-700">
                                    <td class="p-3 font-medium">{{ $assignment->task->titre }}</td>
                                    <td class="p-3">{{ $assignment->task->nombre_livrables_prevus ?? 0 }}</td>
                                    <td class="p-3">
                                        <a
                                            href="{{ route('task-assignments.consulter-my-progression', $assignment->id) }}"
                                            title="Consulter ma progression"
                                            aria-label="Consulter ma progression pour {{ $assignment->task->titre }}"
                                            style="display:inline-flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-width:76px;padding:7px 10px;border:1px solid #15803d;border-radius:6px;background:#15803d;color:#fff;text-decoration:none;"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                                <path d="M0 0h1v15h15v1H0z" fill="none"/>
                                                <path fill-rule="evenodd" d="M10.5 2a.5.5 0 0 1 .5.5V5l2.646-2.647a.5.5 0 0 1 .708.708L11.707 5.707l-3.182-3.182a.5.5 0 0 0-.708 0L4.5 5.041 2.854 3.396a.5.5 0 1 0-.708.708l2 2a.5.5 0 0 0 .707 0L7 5.061l3.646 3.646a.5.5 0 0 0 .708-.708L8.5 4.293V2.5A.5.5 0 0 1 9 2h1.5z"/>
                                            </svg>
                                            <span style="font-size:11px;line-height:1;">Progression</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

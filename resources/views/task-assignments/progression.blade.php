<x-app-layout>
<div class="p-6">
    <h2 class="text-2xl font-bold mb-4">Progression de la tâche</h2>

    <div class="mb-6">
        <p><strong>Intitulé de la tâche :</strong> {{ $assignment->task->titre }}</p>
        <p><strong>Description :</strong> {{ $assignment->task->description ?? 'Aucune description' }}</p>
        <p><strong>Livrables prévus :</strong> {{ $totalLivrables }}</p>
        <p><strong>Utilisateur :</strong> {{ $assignment->user->name }}</p>
        <p><strong>Date affectation :</strong> {{ $assignment->date_affectation }}</p>
        <p><strong>Date limite :</strong> {{ $assignment->date_fin_execution }}</p>
    </div>

    <h3 class="text-xl font-semibold mb-3">Historique des livrables</h3>
    <div class="table-responsive mt-4">
        <table class="table table-bordered table-hover table-striped align-middle">
            <thead class="table-success">
                <tr>
                    <th>Livrable</th>
                    <th>Date soumission</th>
                    <th>Statut</th>
                    <th>Commentaire</th>
                </tr>
            </thead>
            <tbody>
                @forelse($livrables as $livrable)
                    <tr>
                        <td>
                            @if($livrable->type_livrable === 'commentaire')
                                Commentaire : {{ \Illuminate\Support\Str::limit($livrable->commentaire, 100) }}
                            @else
                                {{ $livrable->fichier }}
                            @endif
                        </td>
                        <td>{{ $livrable->date_soumission }}</td>
                        <td>
                            @if($livrable->statut === 'Validé')
                                <span style="color:green">✅ Validé</span>
                            @elseif($livrable->statut === 'Rejeté')
                                <span style="color:red">❌ Rejeté</span>
                            @else
                                <span style="color:orange">🟡 Soumis</span>
                            @endif
                        </td>
                        <td>{{ $livrable->commentaire_validation ?? 'Aucun commentaire' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Aucun livrable soumis.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <hr class="my-5">
    <h3 class="text-xl font-semibold mb-3">Progression automatique</h3>

    <div style="background:#eff6ff;padding:12px;margin-bottom:15px;border-radius:6px;">
        <strong>Progression selon les livrables validés :</strong>
        {{ $livrablesValides }} / {{ $totalLivrables }} livrable(s) validé(s)
    </div>

    <strong>{{ $progressionLivrables }} %</strong>
    <div
        class="progress"
        style="height:30px;"
        role="progressbar"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ $progressionLivrables }}"
    >
        <div
            id="barreProgression"
            class="progress-bar bg-success progress-bar-striped progress-bar-animated"
            style="width: {{ $progressionLivrables }}%;"
        >
            {{ $progressionLivrables }} %
        </div>
    </div>
</div>

</x-app-layout>

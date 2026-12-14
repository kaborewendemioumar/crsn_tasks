<x-app-layout>

<div class="p-6">

    <h2 class="mb-4 text-2xl font-bold">
        @if($livrable->statut === 'Rejeté' || $livrable->statut === 'En correction')
            ✏️ Corriger et resoumettre le livrable
        @else
            Modifier le livrable
        @endif
    </h2>

    @if($livrable->statut === 'Rejeté' || $livrable->statut === 'En correction')
        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-4 text-blue-800">
            <strong>Correction du livrable rejeté :</strong>
            <p>Veuillez corriger les erreurs mentionnées par le manager. Vous pouvez choisir un fichier ou un commentaire.</p>
        </div>

        @if($livrable->commentaire_validation)
            <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800">
                <strong>Commentaires du manager :</strong>
                <p class="mt-2">{{ $livrable->commentaire_validation }}</p>
            </div>
        @endif
    @endif

    <form action="{{ route('livrables.update', $livrable->id) }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf
        @method('PUT')

        <div class="mb-4">
            <label class="mb-2 block font-semibold" for="task_id">Tâche</label>

            <select name="task_id" id="task_id" class="w-full rounded border p-2" required>
                @foreach($tasks as $task)
                    <option value="{{ $task->id }}"
                        {{ old('task_id', $livrable->task_id) == $task->id ? 'selected' : '' }}>
                        {{ $task->titre }}
                    </option>
                @endforeach
            </select>

            @error('task_id')
                <p class="text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <fieldset class="mb-4">
            <legend class="mb-2 font-semibold">Type de livrable</legend>

            <label class="mr-4">
                <input type="radio"
                       name="type_livrable"
                       value="fichier"
                       {{ old('type_livrable', $livrable->type_livrable) === 'fichier' ? 'checked' : '' }}>
                Fichier
            </label>

            <label>
                <input type="radio"
                       name="type_livrable"
                       value="commentaire"
                       {{ old('type_livrable', $livrable->type_livrable) === 'commentaire' ? 'checked' : '' }}>
                Commentaire
            </label>

            @error('type_livrable')
                <p class="text-red-600">{{ $message }}</p>
            @enderror
        </fieldset>

        <!-- Champ fichier -->
        <div id="fichier-livrable" class="mb-4">

            @if($livrable->fichier)
                <p class="mb-2">
                    <a href="{{ route('livrables.download', $livrable->id) }}"
                       target="_blank"
                       class="text-blue-600 underline">
                        Voir le fichier actuel
                    </a>
                </p>
            @endif

            <label for="fichier" class="mb-2 block font-semibold">
                Joindre un fichier (PDF, Word ou Excel, 10 Mo maximum)
            </label>

            <input id="fichier"
                   type="file"
                   name="fichier"
                   accept=".pdf,.doc,.docx,.xls,.xlsx"
                   class="w-full rounded border p-2">

            @error('fichier')
                <p class="text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Champ commentaire -->
        <div id="commentaire-livrable" class="mb-4">

            <label for="commentaire" class="mb-2 block font-semibold">
                Saisir votre commentaire
            </label>

            <textarea id="commentaire"
                      name="commentaire"
                      rows="5"
                      maxlength="10000"
                      class="w-full rounded border p-2"
                      placeholder="Saisissez votre livrable ici...">{{ old('commentaire', $livrable->commentaire) }}</textarea>

            @error('commentaire')
                <p class="text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex gap-2">
            <button
                type="submit"
                style="display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 20px;border:1px solid #15803d;border-radius:6px;background-color:#15803d;color:#fff;font-weight:600;cursor:pointer;"
            >
                @if(in_array($livrable->statut, ['Rejeté', 'En correction'], true))
                    Resoumettre le livrable
                @else
                    Enregistrer et soumettre
                @endif
            </button>

            <a href="{{ route('livrables.index') }}"
               class="rounded bg-gray-500 px-5 py-2 text-white">
                Annuler
            </a>
        </div>

    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const typeInputs = document.querySelectorAll('input[name="type_livrable"]');

            const fichierSection = document.getElementById('fichier-livrable');
            const commentaireSection = document.getElementById('commentaire-livrable');

            const fichierInput = document.getElementById('fichier');
            const commentaireInput = document.getElementById('commentaire');

            function afficherTypeLivrable() {

                const choix = document.querySelector('input[name="type_livrable"]:checked');

                if (!choix) return;

                const commentaireChoisi = choix.value === 'commentaire';

                fichierSection.hidden = commentaireChoisi;
                commentaireSection.hidden = !commentaireChoisi;

                fichierInput.disabled = commentaireChoisi;
                commentaireInput.disabled = !commentaireChoisi;

                fichierInput.required = !commentaireChoisi && !{{ $livrable->fichier ? 'true' : 'false' }};
                commentaireInput.required = commentaireChoisi;
            }

            typeInputs.forEach(function (input) {
                input.addEventListener('change', afficherTypeLivrable);
            });

            afficherTypeLivrable();
        });
    </script>

</div>

</x-app-layout>

<x-app-layout>

<div class="p-6">

    <h2 class="text-2xl font-bold mb-4">
        Soumettre un Livrable
    </h2>

    @if($tasks->isEmpty())

        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800">
            <p class="font-semibold">Aucune tâche ne vous a encore été affectée.</p>
            <p class="mt-1 text-sm">Vous pourrez déposer un livrable dès qu'une tâche vous sera affectée par le responsable.</p>

            <a href="{{ route('livrables.index') }}"
               class="mt-4 inline-block rounded bg-slate-700 px-4 py-2 text-white">
                Retour aux livrables
            </a>
        </div>

    @else

        <form action="{{ route('livrables.store') }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf

            @if ($errors->any())
                <div class="mb-4 rounded bg-red-50 p-3 text-red-700">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <label for="task_id" class="font-semibold">Tâche</label>

            <select name="task_id"
                    id="task_id"
                    class="w-full rounded border p-2 mb-4"
                    required>

                @foreach($tasks as $task)
                    <option value="{{ $task->id }}"
                        {{ old('task_id') == $task->id ? 'selected' : '' }}>
                        {{ $task->titre }}
                    </option>
                @endforeach

            </select>

            <fieldset class="mb-4">
                <legend class="mb-2 font-semibold">Type de livrable</legend>

                <label class="mr-4">
                    <input type="radio"
                           name="type_livrable"
                           value="fichier"
                           {{ old('type_livrable', 'fichier') === 'fichier' ? 'checked' : '' }}>
                    Fichier
                </label>

                <label>
                    <input type="radio"
                           name="type_livrable"
                           value="commentaire"
                           {{ old('type_livrable') === 'commentaire' ? 'checked' : '' }}>
                    Commentaire
                </label>
            </fieldset>

            <!-- Champ fichier -->
            <div id="fichier-livrable" class="mb-4">
                <label for="fichier" class="font-semibold">
                    Joindre un fichier (PDF, Word ou Excel, 10 Mo maximum)
                </label>

                <input type="file"
                       id="fichier"
                       name="fichier"
                       accept=".pdf,.doc,.docx,.xls,.xlsx"
                       class="w-full rounded border p-2">
            </div>

            <!-- Champ commentaire -->
            <div id="commentaire-livrable" class="mb-4" hidden>
                <label for="commentaire" class="font-semibold">
                    Saisir votre commentaire
                </label>

                <textarea id="commentaire"
                          name="commentaire"
                          rows="5"
                          maxlength="10000"
                          class="w-full rounded border p-2"
                          placeholder="Saisissez votre livrable ici...">{{ old('commentaire') }}</textarea>
            </div>

            <button type="submit"
                    class="rounded bg-red-600 px-5 py-2 text-white hover:bg-red-700">
                Soumettre le livrable
            </button>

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

                    fichierInput.required = !commentaireChoisi;
                    fichierInput.disabled = commentaireChoisi;

                    commentaireInput.required = commentaireChoisi;
                    commentaireInput.disabled = !commentaireChoisi;
                }

                typeInputs.forEach(function (input) {
                    input.addEventListener('change', afficherTypeLivrable);
                });

                afficherTypeLivrable();
            });
        </script>

    @endif

</div>

</x-app-layout>


<x-app-layout>

<div class="p-6">

    <h2 class="text-2xl font-bold mb-4">
        Détails du Livrable
    </h2>

    {{-- Messages d'erreur en rouge --}}
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-4 text-red-700">
            <strong>Attention !</strong>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Messages de succès ou d'erreur --}}
    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-300 bg-green-50 p-4 text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-4 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if(session('warning'))
        <div role="alert" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-900">
            {{ session('warning') }}
        </div>
    @endif

    <div style="margin-bottom:20px;">

        <p><strong>ID :</strong> {{ $livrable->id }}</p>
        <p><strong>Intitulé de la tâche :</strong> {{ $livrable->task->titre }}</p>
        <p><strong>Utilisateur :</strong> {{ $livrable->user->name }}</p>

        <p>
            <strong>Type de livrable :</strong>
            {{ $livrable->type_livrable === 'commentaire' ? 'Commentaire simple' : 'Fichier' }}
        </p>

        <p>
            <strong>Statut :</strong>
            @if($livrable->statut === 'Validé')
                <span class="badge bg-success">✅ Validé</span>
            @elseif($livrable->statut === 'Rejeté')
                <span class="badge bg-danger">❌ Rejeté</span>
            @elseif($livrable->statut === 'En correction')
                <span class="badge bg-info">🔄 En correction</span>
            @else
                <span class="badge bg-warning text-dark">⏳ Soumis</span>
            @endif
        </p>

        <p><strong>Date soumission :</strong> {{ $livrable->date_soumission }}</p>

        {{-- Contenu du livrable --}}
        @if($livrable->type_livrable === 'commentaire')
            <div class="mt-4 rounded-lg border bg-gray-50 p-4">
                <strong>Contenu du livrable :</strong>
                <p class="mt-2 whitespace-pre-line">{{ $livrable->commentaire }}</p>
            </div>
        @elseif($livrable->type_livrable === 'fichier' && $livrable->fichier)
            <div class="mt-4">
                <strong>Fichier soumis :</strong>
                <p class="mt-2">{{ $livrable->fichier }}</p>
            </div>
        @endif

        {{-- Commentaire de validation --}}
        @if($livrable->commentaire_validation)
            <div class="mt-4 rounded-lg border border-green-200 bg-green-50 p-4 text-green-800">
                <strong>📝 Commentaire de validation :</strong>
                <p class="mt-2">{{ $livrable->commentaire_validation }}</p>
            </div>
        @endif

        {{-- Motif du rejet --}}
        @if($livrable->commentaire_rejet && $livrable->statut === 'Rejeté')
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-800">
                <strong>❌ Motif du rejet :</strong>
                <p class="mt-2">{{ $livrable->commentaire_rejet }}</p>
            </div>
        @endif

        {{-- Correction disponible pour l'utilisateur --}}
        @if($livrable->statut === 'Rejeté' && auth()->id() === $livrable->user_id)
            <div class="alert alert-info mt-4">
                <strong>💡 Correction disponible :</strong>
                <p>Vous pouvez corriger ce livrable puis le resoumettre pour une nouvelle vérification.</p>

                <a href="{{ route('livrables.edit', $livrable->id) }}"
                   class="btn btn-warning btn-sm">
                    ✏️ Corriger et resoumettre
                </a>
            </div>
        @endif

    </div>

    {{-- Accès au fichier --}}
    @if($livrable->type_livrable === 'fichier' && $livrable->fichier)
        <div>
            <h3 class="text-xl font-semibold mb-2">Fichier</h3>

            <a href="{{ route('livrables.download', $livrable->id) }}"
               target="_blank"
               aria-label="Ouvrir le livrable"
               style="display:inline-flex;align-items:center;padding:10px 15px;background:blue;color:white;text-decoration:none;border-radius:4px;">
                Ouvrir le livrable
            </a>
        </div>
    @endif

    {{-- Validation et rejet --}}
    @if(in_array(auth()->user()->role, ['manager', 'administrateur']) && $livrable->statut === 'Soumis')

        <hr style="margin:30px 0;">

        <h3 class="text-xl font-semibold mb-3">
            Traitement du livrable
        </h3>

        {{-- Formulaire de validation --}}
        <div class="mb-8 rounded-lg border border-green-200 p-4">

            <h4 class="mb-3 font-semibold text-green-700">
                Valider le livrable
            </h4>

            <form action="{{ route('livrables.valider', $livrable->id) }}"
                  method="POST">

                @csrf

                <label class="mb-2 block font-semibold">
                    Commentaire de validation (obligatoire)
                </label>

                <textarea
                    name="commentaire_validation"
                    rows="4"
                    required
                    maxlength="1000"
                    class="w-full rounded border p-3"
                    placeholder="Expliquez pourquoi le livrable est validé...">{{ old('commentaire_validation') }}</textarea>

                @error('commentaire_validation')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <button
                    type="submit"
                    class="mt-3 rounded bg-green-600 px-5 py-2 font-semibold text-white hover:bg-green-700"
                    style="border:1px solid #15803d;background-color:#15803d;color:#fff;cursor:pointer;"
                >
                    Valider
                </button>

            </form>
        </div>

        {{-- Formulaire de rejet --}}
        <div class="rounded-lg border border-red-200 p-4">

            <h4 class="mb-3 font-semibold text-red-700">
                ❌ Rejeter le livrable
            </h4>

            <form action="{{ route('livrables.rejeter', $livrable->id) }}"
                  method="POST">

                @csrf

                <label class="mb-2 block font-semibold">
                    Motif du rejet (obligatoire)
                </label>

                <textarea
                    name="commentaire_rejet"
                    rows="4"
                    required
                    maxlength="1000"
                    class="w-full rounded border p-3"
                    placeholder="Expliquez obligatoirement pourquoi le livrable est rejeté...">{{ old('commentaire_rejet') }}</textarea>

                @error('commentaire_rejet')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <button type="submit"
                        class="mt-3 rounded bg-red-600 px-5 py-2 text-white hover:bg-red-700">
                    ❌ Rejeter
                </button>

            </form>
        </div>

    @endif

</div>

</x-app-layout>

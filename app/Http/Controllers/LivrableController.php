<?php

namespace App\Http\Controllers;

use App\Models\Livrable;
use App\Models\LivrableVersion;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Notifications\LivrableStatusChanged;
use App\Notifications\LivrableSubmitted;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class LivrableController extends Controller
{
    public function index(Request $request)
    {
        $livrables = Livrable::with(['task', 'user'])
            ->when(Auth::user()->role === 'utilisateur', function ($query) {
                $query->where('user_id', Auth::id());
            })
            ->when($request->query('filter') === 'validated', function ($query) {
                $query->where('statut', 'Validé');
            })
            ->when($request->query('filter') === 'submitted', function ($query) {
                $query->where('statut', 'Soumis');
            })
            ->orderByDesc('date_soumission')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livrables.index', compact('livrables'));
    }

    public function create()
    {
        $tasks = Task::whereHas('assignments', function ($query) {
            $query->where('user_id', Auth::id());
        })
            ->orderBy('titre')
            ->get();

        return view('livrables.create', compact('tasks'));
    }


public function store(Request $request)
{
    $validated = $request->validate([
        'task_id' => 'required|exists:tasks,id',
        'type_livrable' => 'required|in:fichier,commentaire',

        'fichier' => [
            'prohibited_if:type_livrable,commentaire',
            'required_if:type_livrable,fichier',
            'nullable',
            'file',
            'mimes:pdf,doc,docx,xls,xlsx',
            'max:10240',
        ],

        'commentaire' => [
            'prohibited_if:type_livrable,fichier',
            'required_if:type_livrable,commentaire',
            'nullable',
            'string',
            'max:10000',
        ],
    ]);

    // Vérifier que l'utilisateur est affecté à cette tâche
    Task::whereHas('assignments', function ($query) {
        $query->where('user_id', Auth::id());
    })->findOrFail($validated['task_id']);

    $nomFichier = null;
    $commentaire = null;

    // Cas 1 : soumission d'un fichier
    if ($validated['type_livrable'] === 'fichier') {
        $nomFichier = Str::uuid().'_'.basename($request->file('fichier')->getClientOriginalName());

        $request->file('fichier')->storeAs(
            'livrables',
            $nomFichier,
            'public'
        );
    }

    // Cas 2 : soumission d'un commentaire
    if ($validated['type_livrable'] === 'commentaire') {
        $commentaire = $validated['commentaire'];
    }

    $livrable = Livrable::create([
        'task_id' => $validated['task_id'],
        'user_id' => Auth::id(),
        'type_livrable' => $validated['type_livrable'],
        'fichier' => $nomFichier,
        'commentaire' => $commentaire,
        'statut' => 'Soumis',
        'date_soumission' => now(),
    ]);
    $this->createLivrableVersion($livrable);

    $notificationSent = $this->notifyAssigningManager($livrable);
    $redirect = redirect()->route('livrables.index');

    return $notificationSent
        ? $redirect->with('success', 'Livrable soumis avec succès.')
        : $redirect->with('warning', 'Livrable soumis, mais le manager n’a pas pu être notifié. Vérifiez l’affectation du responsable et le service de notification.');
}

    public function show(string $id)
    {
        $livrable = Livrable::with(['task', 'user'])->findOrFail($id);

        if (auth()->user()->role === 'utilisateur' && auth()->id() !== $livrable->user_id) {
            abort(403, 'Vous n\'avez pas les autorisations nécessaires.');
        }

        return view('livrables.show', compact('livrable'));
    }

    public function download(string $id)
    {
        $livrable = Livrable::with(['task', 'user'])->findOrFail($id);

        if (auth()->user()->role === 'utilisateur' && auth()->id() !== $livrable->user_id) {
            abort(403, 'Vous n\'avez pas les autorisations nécessaires.');
        }

        if (! $livrable->fichier) {
            abort(404, 'Ce livrable ne contient pas de fichier.');
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->response(
            'livrables/'. $livrable->fichier,
            $livrable->fichier,
            ['Content-Disposition' => 'inline; filename="'. $livrable->fichier .'"']
        );
    }

    public function edit(string $id)
    {
        $livrable = Livrable::findOrFail($id);

        if (Auth::user()->role === 'utilisateur' && $livrable->user_id !== Auth::id()) {
            abort(403, 'Vous ne pouvez pas modifier ce livrable.');
        }

        if (Auth::user()->role === 'utilisateur' && $livrable->statut !== 'Rejeté') {
            abort(403, 'Seul un livrable rejeté peut être corrigé.');
        }

        $tasks = Task::all();

        return view(
            'livrables.edit',
            compact('livrable', 'tasks')
        );
    }


public function update(Request $request, string $id)
{
    $livrable = Livrable::findOrFail($id);

    if (Auth::user()->role === 'utilisateur' && $livrable->user_id !== Auth::id()) {
        abort(403, 'Vous ne pouvez pas modifier ce livrable.');
    }

    if (Auth::user()->role === 'utilisateur' && $livrable->statut !== 'Rejeté') {
        abort(403, 'Seul un livrable rejeté peut être corrigé.');
    }

    $validated = $request->validate([
        'task_id' => 'required|exists:tasks,id',
        'type_livrable' => 'required|in:fichier,commentaire',

        'fichier' => [
            'prohibited_if:type_livrable,commentaire',
            $request->input('type_livrable') === 'fichier' && ! $request->hasFile('fichier') && ! $livrable->fichier
                ? 'required'
                : 'nullable',
            'file',
            'mimes:pdf,doc,docx,xls,xlsx',
            'max:10240',
        ],

        'commentaire' => [
            'prohibited_if:type_livrable,fichier',
            'required_if:type_livrable,commentaire',
            'nullable',
            'string',
            'max:10000',
        ],
    ]);

    $this->ensureCurrentLivrableVersion($livrable);

    $ancienFichier = $livrable->fichier;
    $fichier = null;
    $commentaire = null;

    // Si le type choisi est fichier
    if ($validated['type_livrable'] === 'fichier') {
        if ($request->hasFile('fichier')) {
            $nomFichier = Str::uuid().'_'.basename($request->file('fichier')->getClientOriginalName());

            $request->file('fichier')->storeAs(
                'livrables',
                $nomFichier,
                'public'
            );

            $fichier = $nomFichier;
        } else {
            $fichier = $ancienFichier;
        }
    }

    // Si le type choisi est commentaire
    if ($validated['type_livrable'] === 'commentaire') {
        $commentaire = $validated['commentaire'];
    }

    $resoumission = $livrable->statut === 'Rejeté';
    $contenuModifie = $livrable->type_livrable !== $validated['type_livrable']
        || $livrable->fichier !== $fichier
        || $livrable->commentaire !== $commentaire;
    $newStatut = $resoumission ? 'Soumis' : $livrable->statut;

    $livrable->update([
        'task_id' => $validated['task_id'],
        'type_livrable' => $validated['type_livrable'],
        'fichier' => $fichier,
        'commentaire' => $commentaire,
        'statut' => $newStatut,
        'commentaire_validation' => $resoumission ? null : $livrable->commentaire_validation,
        'commentaire_rejet' => $resoumission ? null : $livrable->commentaire_rejet,
        'date_soumission' => $resoumission ? now() : $livrable->date_soumission,
    ]);

    if ($resoumission || $contenuModifie) {
        $this->createLivrableVersion($livrable);
    }

    $redirect = redirect()->route('livrables.index');

    if ($resoumission && ! $this->notifyAssigningManager($livrable)) {
        return $redirect->with('warning', 'Livrable resoumis, mais le manager n’a pas pu être notifié. Vérifiez l’affectation du responsable et le service de notification.');
    }

    return $redirect->with('success', 'Livrable corrigé et resoumis pour validation.');
}

    private function notifyAssigningManager(Livrable $livrable): bool
    {
        $assignment = TaskAssignment::with(['assignedBy', 'task.plan.user'])
            ->where('task_id', $livrable->task_id)
            ->where('user_id', $livrable->user_id)
            ->latest('id')
            ->first();

        $manager = $assignment?->assignedBy;
        if (! $manager || ! in_array($manager->role, ['manager', 'administrateur'], true)) {
            $manager = $assignment?->task?->plan?->user;
        }

        if (! $manager || ! in_array($manager->role, ['manager', 'administrateur'], true)) {
            Log::warning('Aucun responsable manager ou administrateur n’a été trouvé pour la notification de livrable.', [
                'livrable_id' => $livrable->id,
                'task_id' => $livrable->task_id,
                'user_id' => $livrable->user_id,
            ]);

            return false;
        }

        try {
            $manager->notify(new LivrableSubmitted($livrable->load(['task', 'user'])));
        } catch (HttpClientException | RuntimeException $exception) {
            Log::warning('La notification de soumission de livrable n’a pas pu être envoyée au manager.', [
                'livrable_id' => $livrable->id,
                'manager_id' => $manager->id,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }

        return true;
    }


    public function destroy(string $id)
    {
        $livrable = Livrable::findOrFail($id);

        if (Auth::user()->role === 'utilisateur' && $livrable->user_id !== Auth::id()) {
            abort(403, 'Vous ne pouvez pas supprimer ce livrable.');
        }

        if (Auth::user()->role === 'utilisateur' && in_array($livrable->statut, ['Soumis', 'Validé', 'Rejeté', 'En correction'], true)) {
            abort(403, 'Ce livrable a déjà été traité et ne peut plus être supprimé.');
        }

        $livrable->delete();

        return redirect()
            ->route('livrables.index')
            ->with('success', 'Livrable supprimé.');
    }

public function valider(Request $request, Livrable $livrable)
{
    // Le commentaire de validation est obligatoire
    $validated = $request->validate(
        [
            'commentaire_validation' => 'required|string|max:1000',
        ],
        [
            'commentaire_validation.required' => 'Veuillez saisir un commentaire de validation avant de valider ce livrable.',
            'commentaire_validation.max' => 'Le commentaire de validation ne doit pas dépasser 1000 caractères.',
        ]
    );

    // Empêcher une double validation
    if ($livrable->statut !== 'Soumis') {
        return back()->with('error', 'Ce livrable a déjà été traité.');
    }

    $livrable->update([
        'statut' => 'Validé',
        'commentaire_validation' => $validated['commentaire_validation'],
    ]);
    $this->updateCurrentLivrableVersionStatus($livrable);

    $notificationSent = $this->notifyLivrableOwner($livrable);

    $nombreLivrablesPrevus = (int) $livrable->task->nombre_livrables_prevus;

    $nombreLivrablesValides = $livrable->task->livrables()
        ->where('statut', 'Validé')
        ->count();

    if ($nombreLivrablesPrevus > 0 && $nombreLivrablesValides >= $nombreLivrablesPrevus) {
        $livrable->task->update(['statut' => 'Terminée']);
        $livrable->task->plan->synchroniserStatut();
    }

    return $notificationSent
        ? back()->with('success', 'Livrable validé avec succès.')
        : back()->with('warning', 'Livrable validé, mais la notification n’a pas pu être envoyée. Vérifiez la connexion SMTP ou le canal de notification du destinataire.');
}



public function rejeter(Request $request, Livrable $livrable)
{
    // Le motif du rejet est obligatoire
    $validated = $request->validate(
        [
            'commentaire_rejet' => 'required|string|max:1000',
        ],
        [
            'commentaire_rejet.required' => 'Veuillez saisir un motif de rejet avant de rejeter ce livrable.',
            'commentaire_rejet.max' => 'Le motif du rejet ne doit pas dépasser 1000 caractères.',
        ]
    );

    // Empêcher un double traitement
    if ($livrable->statut !== 'Soumis') {
        return back()->with('error', 'Ce livrable a déjà été traité.');
    }

    $livrable->update([
        'statut' => 'Rejeté',
        'commentaire_rejet' => $validated['commentaire_rejet'],
    ]);
    $this->updateCurrentLivrableVersionStatus($livrable);

    $notificationSent = $this->notifyLivrableOwner($livrable);

    return $notificationSent
        ? back()->with('success', 'Livrable rejeté.')
        : back()->with('warning', 'Livrable rejeté, mais la notification n’a pas pu être envoyée. Vérifiez la connexion SMTP ou le canal de notification du destinataire.');
}

private function notifyLivrableOwner(Livrable $livrable): bool
{
    $livrable->load(['task', 'user']);

    try {
        $livrable->user->notify(new LivrableStatusChanged($livrable));
    } catch (HttpClientException | RuntimeException $exception) {
        Log::warning('La notification de changement de statut du livrable n’a pas pu être envoyée.', [
            'livrable_id' => $livrable->id,
            'user_id' => $livrable->user_id,
            'statut' => $livrable->statut,
            'exception' => $exception->getMessage(),
        ]);

        return false;
    }

    return true;
}

private function createLivrableVersion(Livrable $livrable): LivrableVersion
{
    return $livrable->versions()->create([
        'version' => ((int) $livrable->versions()->max('version')) + 1,
        'type_livrable' => $livrable->type_livrable,
        'fichier' => $livrable->fichier,
        'commentaire' => $livrable->commentaire,
        'statut' => $livrable->statut,
        'commentaire_validation' => $livrable->commentaire_validation,
        'commentaire_rejet' => $livrable->commentaire_rejet,
        'date_soumission' => $livrable->date_soumission,
    ]);
}

private function ensureCurrentLivrableVersion(Livrable $livrable): void
{
    if (! $livrable->versions()->exists()) {
        $this->createLivrableVersion($livrable);
    }
}

private function updateCurrentLivrableVersionStatus(Livrable $livrable): void
{
    $this->ensureCurrentLivrableVersion($livrable);

    $livrable->versions()
        ->reorder('version', 'desc')
        ->firstOrFail()
        ->update([
            'statut' => $livrable->statut,
            'commentaire_validation' => $livrable->commentaire_validation,
            'commentaire_rejet' => $livrable->commentaire_rejet,
            'date_validation_rejet' => now(),
        ]);
}
}
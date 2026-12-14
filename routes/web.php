<?php
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskAssignmentController;
use App\Http\Controllers\LivrableController;
use App\Http\Controllers\LivrableHistoryController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\TaskAssignmentHistoryController;
use App\Http\Controllers\RapportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

Route::get('/account-pending', function (Request $request) {
    if (Auth::check() && ! Auth::user()->active) {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    return view('auth.account-pending');
})->name('account.pending');

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/aide', function () {

return view('aide.index');

})->name('aide');

Route::get('/aide/guide', function () {

return view('aide.guide');

})->name('aide.guide');

    

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

use App\Models\Plan;
use App\Models\Task;
use App\Models\Livrable;

Route::get('/dashboard', function () {

    return view('dashboard', [

        'plans' => Plan::count(),

        'tasks' => Task::count(),

        'tasks_attente' => Task::where(
            'statut',
            'En attente'
        )->count(),

        'tasks_terminees' => Task::where(
            'statut',
            'Terminée'
        )->count(),

        'tasks_retard' => Task::where('date_limite', '<', now())
            ->whereNotIn('statut', ['Terminée', 'Annulée'])
            ->count(),

        'livrables_soumis' => Livrable::where(
            'statut',
            'Soumis'
        )->count(),

        'livrables_valides' => Livrable::where(
            'statut',
            'Validé'
        )->count(),

    ]);

})->middleware(['auth', 'active'])->name('dashboard');
/*
|--------------------------------------------------------------------------
| Profil utilisateur
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Administrateur + Manager
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'active',
    'role:administrateur,manager'
])->group(function () {

    Route::resource('plans', PlanController::class);

    Route::resource('tasks', TaskController::class);

    Route::resource(
        'task-assignments',
        TaskAssignmentController::class
    );

    

    // Voir la progression d'une affectation
Route::get(
    'task-assignments/{id}/progression',
    [TaskAssignmentController::class, 'progression']
)
->name('task-assignments.progression');

// Enregistrer ou modifier l'évaluation de progression
Route::post(
    'task-assignments/{id}/progression',
    [TaskAssignmentController::class, 'enregistrerProgression']
)
->name('task-assignments.enregistrerProgression');

    // Validation des livrables
    Route::post(
        'livrables/{livrable}/valider',
        [LivrableController::class, 'valider']
    )->name('livrables.valider');

    // Rejet des livrables
    Route::post(
        'livrables/{livrable}/rejeter',
        [LivrableController::class, 'rejeter']
    )->name('livrables.rejeter');

    // Validation des rapports
Route::post(
    'rapports/{rapport}/valider',
    [RapportController::class, 'valider']
)->name('rapports.valider');

    // Rejet des rapports
Route::post(
    'rapports/{rapport}/rejeter',
    [RapportController::class, 'rejeter']
)->name('rapports.rejeter');



});

/*
|--------------------------------------------------------------------------
| Administrateur
|--------------------------------------------------------------------------
*/


Route::middleware([
    'auth',
    'active',
    'role:administrateur'
])->group(function () {

    Route::resource(
        'users',
        UserController::class
    );

    Route::put(
        'users/{id}/password',
        [UserController::class, 'updatePassword']
    )->name('users.updatePassword');

});

/*
|--------------------------------------------------------------------------
| Utilisateur
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'active',
    'role:utilisateur,administrateur,manager'
])->group(function () {

    Route::get('historique', [HistoryController::class, 'index'])
        ->name('history.index');

    Route::get('historique-affectations', [TaskAssignmentHistoryController::class, 'index'])
        ->name('task-assignments.history');

    Route::get(
        'mes-taches',
        [TaskAssignmentController::class, 'myTasks']
    )->name('task-assignments.my-tasks');

    Route::get(
        'ma-progression',
        [TaskAssignmentController::class, 'myProgression']
    )->middleware('role:utilisateur')->name('task-assignments.my-progression');

    Route::get(
        'ma-progression/{id}/consulter',
        [TaskAssignmentController::class, 'consulterMyProgression']
    )->middleware('role:utilisateur')->name('task-assignments.consulter-my-progression');



    Route::resource(
        'livrables',
        LivrableController::class
    );

    Route::get('livrables/{livrable}/download', [LivrableController::class, 'download'])
        ->name('livrables.download');

    Route::get('historique-livrables', [LivrableHistoryController::class, 'index'])
        ->name('livrables.history');

    Route::get('historique-livrables/{version}/download', [LivrableHistoryController::class, 'download'])
        ->name('livrables.history.download');

    Route::resource(
        'rapports',
        RapportController::class
    );

});
Route::get('/bienvenue', function () {
    return view('bienvenue');
})->middleware('auth')->name('bienvenue');

require __DIR__.'/auth.php';




Route::get('/diagnostic-session', function () {
    return response()->json([
        'test' => 'Reponse Laravel',
    ])->header('X-Laravel-Test', 'present')
      ->header('Content-Type', 'application/json')
      ->header(
          'Set-Cookie',
          'laravel_test_cookie=ok; Path=/; Max-Age=300; Secure; HttpOnly; SameSite=Lax'
      );
});

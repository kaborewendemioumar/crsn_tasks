<?php

namespace App\Http\Controllers;

use App\Models\LivrableVersion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LivrableHistoryController extends Controller
{
    public function index()
    {
        $versions = LivrableVersion::with(['livrable.task', 'livrable.user'])
            ->when(Auth::user()->role === 'utilisateur', function ($query) {
                $query->whereHas('livrable', function ($livrablesQuery) {
                    $livrablesQuery->where('user_id', Auth::id());
                });
            })
            ->orderByDesc('date_soumission')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livrables.history', compact('versions'));
    }

    public function download(LivrableVersion $version)
    {
        $version->load('livrable');

        if (Auth::user()->role === 'utilisateur' && Auth::id() !== $version->livrable->user_id) {
            abort(403, 'Vous ne pouvez pas consulter cet historique.');
        }

        if ($version->type_livrable === 'commentaire') {
            return response()->streamDownload(
                function () use ($version): void {
                    echo $version->commentaire;
                },
                'livrable-'.$version->livrable_id.'-version-'.$version->version.'.txt',
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        if (! $version->fichier) {
            abort(404, 'Cette version ne contient pas de fichier.');
        }

        $path = 'livrables/'.$version->fichier;
        if (! Storage::disk('public')->exists($path)) {
            abort(404, 'Le fichier de cette version est introuvable.');
        }

        return Storage::disk('public')->download($path, basename($version->fichier));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Livrable extends Model
{
    protected $fillable = [
    'task_id',
    'user_id',
    'type_livrable',
    'fichier',
    'commentaire',
    'commentaire_validation',
    'commentaire_rejet',
    'statut',
    'date_soumission',
];

    protected $casts = [
        'date_soumission' => 'datetime',
    ];

    /**
     * Le livrable appartient à une tâche
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Le livrable appartient à un utilisateur
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LivrableVersion::class)->orderBy('version');
    }
}
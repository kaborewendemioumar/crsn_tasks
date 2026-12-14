<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LivrableVersion extends Model
{
    protected $fillable = [
        'livrable_id',
        'version',
        'type_livrable',
        'fichier',
        'commentaire',
        'statut',
        'commentaire_validation',
        'commentaire_rejet',
        'date_soumission',
        'date_validation_rejet',
    ];

    protected $casts = [
        'date_soumission' => 'datetime',
        'date_validation_rejet' => 'datetime',
    ];

    public function livrable(): BelongsTo
    {
        return $this->belongsTo(Livrable::class);
    }
}

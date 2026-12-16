<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CelulaIntegrante extends Model
{
    protected $table = 'celula_integrantes';

    protected $fillable = [
        'persona_id',
        'celula_id',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'estado' => 'integer',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function celula(): BelongsTo
    {
        return $this->belongsTo(Celula::class, 'celula_id')->withTrashed();
    }
}

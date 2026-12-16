<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CelulaResponsable extends Model
{
    protected $table = 'celula_responsables';

    // Solo tiene created_at
    public const UPDATED_AT = null;

    protected $fillable = [
        'celula_id',
        'persona_id',
        'cargo',
        'numero',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'estado' => 'integer',
        'numero' => 'integer',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function celula(): BelongsTo
    {
        return $this->belongsTo(Celula::class, 'celula_id')->withTrashed();
    }

    public function getPuestoAttribute(): string
    {
        return Celula::CARGOS[$this->cargo][0] ?? $this->cargo;
    }
}

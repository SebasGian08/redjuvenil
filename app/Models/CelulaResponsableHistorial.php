<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CelulaResponsableHistorial extends Model
{
    protected $table = 'celula_responsables_historial';

    public const UPDATED_AT = null;

    protected $fillable = [
        'celula_id',
        'persona_id',
        'cargo',
        'numero',
        'fecha_inicio',
        'fecha_fin',
        'motivo',
        'usuario_registro_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function celula(): BelongsTo
    {
        return $this->belongsTo(Celula::class, 'celula_id')->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_registro_id');
    }
}

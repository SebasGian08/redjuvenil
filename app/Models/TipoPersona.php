<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoPersona extends Model
{
    protected $table = 'personas_tipo';

    /** Tipo que se asigna solo al marcar a la persona como bautizada. */
    public const BAUTIZADO = 'BAUTIZADO';

    /** Tipos sin función a cargo: son los que pasan a BAUTIZADO (y al primero se vuelve si se desmarca). */
    public const BASE = ['ASISTENTE', 'MIEMBRO', 'VISITANTE'];

    // La tabla personas_tipo no tiene created_at / updated_at
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'integer',
    ];

    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class, 'tipo_persona_id');
    }
}

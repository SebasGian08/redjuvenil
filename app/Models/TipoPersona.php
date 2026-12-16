<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoPersona extends Model
{
    protected $table = 'personas_tipo';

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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ministerio extends Model
{
    protected $table = 'ministerios';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'integer',
    ];

    public function personas(): BelongsToMany
    {
        return $this->belongsToMany(Persona::class, 'persona_ministerio', 'ministerio_id', 'persona_id')
            ->withPivot(['fecha_inicio', 'fecha_fin', 'estado', 'observaciones']);
    }
}

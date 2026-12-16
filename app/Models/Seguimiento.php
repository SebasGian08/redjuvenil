<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Seguimiento extends Model
{
    protected $table = 'seguimientos';

    protected $fillable = [
        'celula_id',
        'persona_id',
        'tipo_contacto_id',
        'fecha_contacto',
        'detalle',
        'oracion',
        'responsable_persona_id',
        'usuario_registro_id',
    ];

    protected $casts = [
        'fecha_contacto' => 'date',
    ];

    public function celula(): BelongsTo
    {
        return $this->belongsTo(Celula::class, 'celula_id')->withTrashed();
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoContacto::class, 'tipo_contacto_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'responsable_persona_id')->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_registro_id');
    }
}

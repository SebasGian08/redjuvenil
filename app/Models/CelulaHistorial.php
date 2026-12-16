<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CelulaHistorial extends Model
{
    protected $table = 'celula_historial';

    public const UPDATED_AT = null;

    public const ACCIONES = [
        'INGRESO' => ['Ingreso', 'success'],
        'TRASLADO' => ['Traslado', 'info'],
        'RETIRO' => ['Retiro', 'danger'],
        'REINGRESO' => ['Reingreso', 'primary'],
    ];

    protected $fillable = [
        'persona_id',
        'celula_anterior_id',
        'celula_nueva_id',
        'tipo_accion',
        'fecha_movimiento',
        'motivo',
        'usuario_registro_id',
    ];

    protected $casts = [
        'fecha_movimiento' => 'date',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function celulaAnterior(): BelongsTo
    {
        return $this->belongsTo(Celula::class, 'celula_anterior_id')->withTrashed();
    }

    public function celulaNueva(): BelongsTo
    {
        return $this->belongsTo(Celula::class, 'celula_nueva_id')->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_registro_id');
    }
}

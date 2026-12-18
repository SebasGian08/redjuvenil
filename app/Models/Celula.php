<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Celula extends Model
{
    use SoftDeletes;

    protected $table = 'celulas';

    /** Cargos de responsables (cantidad libre por célula): clave => [singular, plural] */
    public const CARGOS = [
        'SUPERVISOR' => ['Supervisor', 'Supervisores'],
        'LIDER' => ['Tutor', 'Tutores'], // en la base se guarda como LIDER
        'TIMONEO' => ['Timoneo', 'Timoneos'],
    ];

    protected $fillable = [
        'ministerio_id',
        'codigo',
        'nombre',
        'estado',
    ];

    protected $casts = [
        'estado' => 'integer',
    ];

    public function ministerio(): BelongsTo
    {
        return $this->belongsTo(Ministerio::class, 'ministerio_id');
    }

    /** Todos los registros de integrantes (actuales e históricos). */
    public function integrantes(): HasMany
    {
        return $this->hasMany(CelulaIntegrante::class, 'celula_id');
    }

    /** Integrantes actuales. */
    public function integrantesActivos(): HasMany
    {
        return $this->integrantes()->where('estado', 1)->whereNull('fecha_fin');
    }

    public function responsables(): HasMany
    {
        return $this->hasMany(CelulaResponsable::class, 'celula_id');
    }

    /** Supervisores, tutores y timoneos actuales. */
    public function responsablesActivos(): HasMany
    {
        return $this->responsables()->where('estado', 1)->whereNull('fecha_fin');
    }
}

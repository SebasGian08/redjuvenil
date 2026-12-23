<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Persona extends Model
{
    use SoftDeletes;

    protected $table = 'personas';

    /** Grados de instrucción: valor guardado => texto visible. */
    public const GRADOS = [
        'SECUNDARIA' => 'Secundaria',
        'TECNICO_INCOMPLETO' => 'Superior técnico incompleto',
        'TECNICO_COMPLETO' => 'Superior técnico completo',
        'UNIVERSITARIO_INCOMPLETO' => 'Superior universitario incompleto',
        'UNIVERSITARIO_COMPLETO' => 'Superior universitario completo',
        'POSGRADO' => 'Posgrado',
    ];

    protected $fillable = [
        'tipo_persona_id',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'documento_tipo',
        'documento_numero',
        'fecha_nacimiento',
        'sexo',
        'telefono',
        'celular',
        'email',
        'direccion',
        'distrito',
        'grado_instruccion',
        'profesion',
        'emergencia_nombre',
        'emergencia_celular',
        'fecha_conversion',
        'bautizado',
        'fecha_bautismo',
        'observaciones',
        'estado',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'fecha_conversion' => 'date',
        'fecha_bautismo' => 'date',
        'bautizado' => 'integer',
        'estado' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(fn (Persona $persona) => $persona->ajustarTipoBautizado());
    }

    /**
     * Bautizado => tipo BAUTIZADO, y al revés si se desmarca.
     * Quien tiene una función (tutor, timoteo, servidor, etc.) conserva su tipo.
     */
    private function ajustarTipoBautizado(): void
    {
        $tipos = TipoPersona::where('estado', 1)
            ->whereIn('nombre', [TipoPersona::BAUTIZADO, ...TipoPersona::BASE])
            ->pluck('id', 'nombre');
        $idBautizado = $tipos->get(TipoPersona::BAUTIZADO);

        if (! $idBautizado) {
            return;
        }

        $idsBase = $tipos->only(TipoPersona::BASE);

        if ($this->bautizado && $idsBase->contains($this->tipo_persona_id)) {
            $this->tipo_persona_id = $idBautizado;
        } elseif (! $this->bautizado && (int) $this->tipo_persona_id === $idBautizado) {
            $this->tipo_persona_id = $tipos->get('ASISTENTE') ?? $tipos->get('MIEMBRO') ?? $idBautizado;
        }
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoPersona::class, 'tipo_persona_id');
    }

    /** Todos los ministerios en los que estuvo o está (con fechas). */
    public function ministerios(): BelongsToMany
    {
        return $this->belongsToMany(Ministerio::class, 'persona_ministerio', 'persona_id', 'ministerio_id')
            ->withPivot(['id', 'fecha_inicio', 'fecha_fin', 'estado', 'observaciones']);
    }

    /** Ministerios a los que pertenece actualmente. */
    public function ministeriosActivos(): BelongsToMany
    {
        return $this->ministerios()
            ->wherePivot('estado', 1)
            ->wherePivotNull('fecha_fin');
    }

    /** Células donde es integrante actualmente (sin contar células eliminadas). */
    public function celulasActuales(): HasMany
    {
        return $this->hasMany(CelulaIntegrante::class, 'persona_id')
            ->where('estado', 1)->whereNull('fecha_fin')
            ->whereHas('celula', fn ($c) => $c->withoutTrashed());
    }

    /** Cargos actuales en células: supervisor, tutor o timoneo. */
    public function cargosCelula(): HasMany
    {
        return $this->hasMany(CelulaResponsable::class, 'persona_id')
            ->where('estado', 1)->whereNull('fecha_fin')
            ->whereHas('celula', fn ($c) => $c->withoutTrashed());
    }

    public function usuario(): HasOne
    {
        return $this->hasOne(Usuario::class, 'persona_id');
    }

    public function getEdadAttribute(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellido_paterno} {$this->apellido_materno}");
    }
}

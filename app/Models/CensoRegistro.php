<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Respuesta del formulario público del censo, a la espera de verificación. */
class CensoRegistro extends Model
{
    protected $table = 'censo_registros';

    /** Nombre visible en el formulario público, el menú y la verificación. */
    public const NOMBRE = 'Registro 2027';

    public const PENDIENTE = 'PENDIENTE';
    public const APROBADO = 'APROBADO';
    public const RECHAZADO = 'RECHAZADO';

    /** Lo que llena la persona. El estado y la revisión no se asignan en masa. */
    protected $fillable = [
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'celular',
        'fecha_nacimiento',
        'sexo',
        'direccion',
        'distrito',
        'ministerio_id',
        'bautizado',
        'fecha_bautismo',
        'grado_instruccion',
        'profesion',
        'emergencia_nombre',
        'emergencia_celular',
    ];

    protected $attributes = ['estado' => self::PENDIENTE];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'fecha_bautismo' => 'date',
        'bautizado' => 'integer',
        'fecha_revision' => 'datetime',
    ];

    public function ministerio(): BelongsTo
    {
        return $this->belongsTo(Ministerio::class, 'ministerio_id');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_revision_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellido_paterno} {$this->apellido_materno}");
    }
}

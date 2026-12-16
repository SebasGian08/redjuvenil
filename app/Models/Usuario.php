<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    protected $fillable = [
        'persona_id',
        'username',
        'email',
        'password',
        'estado',
        'ultimo_acceso',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
        'ultimo_acceso' => 'datetime',
        'estado' => 'integer',
    ];

    /** Códigos de permiso del usuario, calculados una vez por petición. */
    protected ?Collection $codigosPermiso = null;

    /**
     * La tabla usuarios no tiene columna remember_token,
     * así que se desactiva la opción "recordarme".
     */
    public function getRememberTokenName()
    {
        return '';
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'usuario_id', 'rol_id');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    /** Iniciales para el avatar: primer nombre + apellido paterno (ej.: SV). */
    public function getInicialesAttribute(): string
    {
        $p = $this->persona;
        if ($p && trim((string) $p->nombres) !== '') {
            return mb_strtoupper(mb_substr(trim($p->nombres), 0, 1) . mb_substr(trim((string) $p->apellido_paterno), 0, 1));
        }

        return mb_strtoupper(mb_substr($this->username, 0, 2));
    }

    public function tieneRol(string $nombre): bool
    {
        return $this->roles->where('estado', 1)->contains('nombre', $nombre);
    }

    public function esAdministrador(): bool
    {
        return $this->tieneRol(Rol::ADMINISTRADOR);
    }

    /** Permisos activos que vienen de los roles activos del usuario. */
    public function codigosPermiso(): Collection
    {
        if ($this->codigosPermiso === null) {
            $this->codigosPermiso = Permiso::query()
                ->where('estado', 1)
                ->whereHas('roles', function ($q) {
                    $q->where('roles.estado', 1)
                      ->whereIn('roles.id', $this->roles()->select('roles.id'));
                })
                ->pluck('codigo');
        }

        return $this->codigosPermiso;
    }

    public function tienePermiso(string $codigo): bool
    {
        return $this->codigosPermiso()->contains($codigo);
    }

    /** Ve el seguimiento de todas las células (administrador o permiso seguimientos.todas). */
    public function veTodoElSeguimiento(): bool
    {
        return $this->esAdministrador() || $this->tienePermiso('seguimientos.todas');
    }

    /**
     * Ids de las células cuyo seguimiento puede ver y registrar:
     * todas, o solo aquellas donde su persona es tutor o timoneo actual.
     */
    public function idsCelulasSeguimiento(): array
    {
        if ($this->veTodoElSeguimiento()) {
            return Celula::pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if (! $this->persona_id) {
            return [];
        }

        return CelulaResponsable::query()
            ->where('persona_id', $this->persona_id)
            ->where('estado', 1)
            ->whereNull('fecha_fin')
            ->pluck('celula_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function getNombreMostrarAttribute(): string
    {
        return $this->persona?->nombre_completo ?: $this->username;
    }
}

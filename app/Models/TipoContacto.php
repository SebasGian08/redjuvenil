<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoContacto extends Model
{
    protected $table = 'tipos_contacto';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'integer',
    ];

    public function seguimientos(): HasMany
    {
        return $this->hasMany(Seguimiento::class, 'tipo_contacto_id');
    }
}

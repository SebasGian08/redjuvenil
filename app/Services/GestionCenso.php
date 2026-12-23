<?php

namespace App\Services;

use App\Models\CensoRegistro;
use App\Models\Ministerio;
use App\Models\Persona;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Valida las respuestas del censo y las pasa a la tabla personas al aprobarlas.
 */
class GestionCenso
{
    public function __construct(private GestionMinisterios $ministerios)
    {
    }

    /** Redes (ministerios activos) que se pueden elegir en el censo. */
    public function redes(): Collection
    {
        return Ministerio::where('estado', 1)->orderBy('nombre')->get();
    }

    /** Valida los datos del censo (los usan el formulario público y la verificación). */
    public function validar(Request $request): array
    {
        foreach (['nombres', 'apellido_paterno', 'apellido_materno', 'direccion', 'distrito', 'profesion', 'emergencia_nombre'] as $campo) {
            if (is_string($request->input($campo))) {
                $request->merge([$campo => preg_replace('/\s+/u', ' ', trim($request->input($campo)))]);
            }
        }

        $celular = ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 \-]{5,}$/'];

        $datos = $request->validate([
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:80'],
            'apellido_materno' => ['nullable', 'string', 'max:80'],
            'celular' => $celular,
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'sexo' => ['required', Rule::in(['M', 'F'])],
            'direccion' => ['required', 'string', 'max:250'],
            'distrito' => ['required', 'string', 'max:80'],
            // 0 = ninguna o no sabe
            'ministerio_id' => ['required', Rule::in([0, ...$this->redes()->modelKeys()])],
            'bautizado' => ['required', Rule::in(['0', '1'])],
            'fecha_bautismo' => ['nullable', 'exclude_if:bautizado,0', 'date_format:Y-m-d', 'after_or_equal:fecha_nacimiento', 'before_or_equal:today'],
            'grado_instruccion' => ['required', Rule::in(array_keys(Persona::GRADOS))],
            'profesion' => ['nullable', 'string', 'max:100'],
            'emergencia_nombre' => ['required', 'string', 'max:150'],
            'emergencia_celular' => $celular,
        ], [
            'before_or_equal' => 'La :attribute no puede ser una fecha futura.',
            'fecha_nacimiento.after' => 'Revisa el año de la fecha de nacimiento.',
            'fecha_bautismo.after_or_equal' => 'La fecha de bautismo no puede ser anterior a la de nacimiento.',
            'regex' => 'Escribe un número válido en :attribute.',
            'bautizado.required' => 'Indica si está bautizado(a).',
        ], [
            'apellido_paterno' => 'apellido paterno',
            'apellido_materno' => 'apellido materno',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'direccion' => 'dirección',
            'ministerio_id' => 'red',
            'fecha_bautismo' => 'fecha de bautismo',
            'grado_instruccion' => 'grado de instrucción',
            'profesion' => 'profesión',
            'emergencia_nombre' => 'contacto de emergencia',
            'emergencia_celular' => 'celular de emergencia',
        ]);

        $datos['ministerio_id'] = (int) $datos['ministerio_id'] ?: null;
        $datos['bautizado'] = (int) $datos['bautizado'];
        $datos['fecha_bautismo'] = $datos['fecha_bautismo'] ?? null;

        return $datos;
    }

    /** Personas ya registradas que podrían ser la misma: igual celular, o igual primer nombre y apellido paterno. */
    public function coincidencias(CensoRegistro $registro): Collection
    {
        $nombreCompleto = DB::raw("CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno)");
        $contiene = fn (string $texto) => '%' . addcslashes($texto, '%_\\') . '%';
        $celular = substr(preg_replace('/\D/', '', $registro->celular), -9);

        return Persona::with(['tipo', 'ministeriosActivos'])
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w
                    ->where($nombreCompleto, 'like', $contiene(explode(' ', $registro->nombres)[0]))
                    ->where($nombreCompleto, 'like', $contiene($registro->apellido_paterno)))
                ->orWhereRaw("RIGHT(REPLACE(REPLACE(REPLACE(celular, ' ', ''), '-', ''), '+', ''), 9) = ?", [$celular]))
            ->orderBy('nombres')
            ->limit(20)
            ->get();
    }

    /**
     * Pasa el registro a personas: crea una nueva o actualiza la indicada.
     * Al actualizar, lo que quedó vacío en el censo no borra lo que ya había.
     */
    public function aprobar(CensoRegistro $registro, array $datos, ?int $personaId, ?int $tipoId, int $usuarioId): Persona
    {
        return DB::transaction(function () use ($registro, $datos, $personaId, $tipoId, $usuarioId) {
            $registro = $this->bloquear($registro);
            $ministerioId = $datos['ministerio_id'];
            unset($datos['ministerio_id']);

            if ($personaId) {
                $persona = Persona::lockForUpdate()->findOrFail($personaId);
                $cambios = array_filter($datos, fn ($v) => $v !== null && $v !== '');
                // Si ya figura como bautizada, un "No" del censo no le quita el bautizo
                if (! $datos['bautizado']) {
                    unset($cambios['bautizado']);
                }
                $persona->update($cambios);
            } else {
                $persona = Persona::create($datos + ['tipo_persona_id' => $tipoId, 'estado' => 1]);
            }

            // Agrega la red sin quitar otras en las que ya esté
            if ($ministerioId) {
                $this->ministerios->asegurar($persona, $ministerioId);
            }

            $this->cerrar($registro, CensoRegistro::APROBADO, $usuarioId, ['persona_id' => $persona->id, 'motivo_rechazo' => null]);

            return $persona;
        });
    }

    public function rechazar(CensoRegistro $registro, ?string $motivo, int $usuarioId): void
    {
        DB::transaction(fn () => $this->cerrar(
            $this->bloquear($registro), CensoRegistro::RECHAZADO, $usuarioId, ['motivo_rechazo' => $motivo]
        ));
    }

    /** Evita que dos usuarios aprueben el mismo registro a la vez. */
    private function bloquear(CensoRegistro $registro): CensoRegistro
    {
        $registro = CensoRegistro::lockForUpdate()->findOrFail($registro->id);

        if ($registro->estado === CensoRegistro::APROBADO) {
            throw ValidationException::withMessages(['registro' => 'Este registro ya fue aprobado.']);
        }

        return $registro;
    }

    private function cerrar(CensoRegistro $registro, string $estado, int $usuarioId, array $extra): void
    {
        $registro->forceFill($extra + [
            'estado' => $estado,
            'usuario_revision_id' => $usuarioId,
            'fecha_revision' => now(),
        ])->save();
    }
}

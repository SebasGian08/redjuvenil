<?php

namespace App\Services;

use App\Models\Celula;
use App\Models\CelulaHistorial;
use App\Models\CelulaIntegrante;
use App\Models\CelulaResponsable;
use App\Models\CelulaResponsableHistorial;
use App\Models\Persona;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Movimientos de integrantes y responsables de células.
 * Cada movimiento queda registrado en su tabla de historial.
 *
 * Regla: una persona pertenece a una sola célula a la vez.
 */
class GestionCelulas
{
    public function __construct(private GestionMinisterios $ministerios)
    {
    }

    /** Integración actual de la persona (en cualquier célula), si tiene. */
    public function integracionActual(int $personaId): ?CelulaIntegrante
    {
        return CelulaIntegrante::query()
            ->where('persona_id', $personaId)
            ->where('estado', 1)
            ->whereNull('fecha_fin')
            ->first();
    }

    /**
     * Agrega una persona a la célula.
     * Si ya está en otra célula, se hace un traslado. Si estuvo antes en alguna, es un reingreso.
     * Devuelve el tipo de movimiento realizado.
     */
    public function agregarIntegrante(Celula $celula, Persona $persona, string $fecha, ?string $observaciones): string
    {
        return DB::transaction(function () use ($celula, $persona, $fecha, $observaciones) {
            $actual = $this->integracionActual($persona->id);

            if ($actual && $actual->celula_id === $celula->id) {
                throw ValidationException::withMessages([
                    'persona_id' => "{$persona->nombre_completo} ya es integrante de esta célula.",
                ]);
            }

            if ($actual) {
                $this->trasladar($actual, $celula, $fecha, $observaciones);
                return 'TRASLADO';
            }

            $tuvoCelula = CelulaIntegrante::where('persona_id', $persona->id)->exists();
            $accion = $tuvoCelula ? 'REINGRESO' : 'INGRESO';

            CelulaIntegrante::create([
                'persona_id' => $persona->id,
                'celula_id' => $celula->id,
                'fecha_inicio' => $fecha,
                'estado' => 1,
                'observaciones' => $observaciones,
            ]);

            $this->registrarMovimiento($persona->id, null, $celula->id, $accion, $fecha, $observaciones);
            $this->asegurarMinisterio($persona->id, $celula, $fecha);

            return $accion;
        });
    }

    /** Retira al integrante de su célula. */
    public function retirar(CelulaIntegrante $integrante, string $fecha, ?string $motivo): void
    {
        $this->validarFechaFin($integrante, $fecha);

        DB::transaction(function () use ($integrante, $fecha, $motivo) {
            $integrante->update(['fecha_fin' => $fecha, 'estado' => 0]);
            $this->registrarMovimiento($integrante->persona_id, $integrante->celula_id, null, 'RETIRO', $fecha, $motivo);
        });
    }

    /** Mueve al integrante a otra célula. */
    public function trasladar(CelulaIntegrante $integrante, Celula $destino, string $fecha, ?string $motivo): void
    {
        if ($integrante->celula_id === $destino->id) {
            throw ValidationException::withMessages(['celula_destino_id' => 'Elige una célula distinta a la actual.']);
        }
        $this->validarFechaFin($integrante, $fecha);

        DB::transaction(function () use ($integrante, $destino, $fecha, $motivo) {
            $integrante->update(['fecha_fin' => $fecha, 'estado' => 0]);

            CelulaIntegrante::create([
                'persona_id' => $integrante->persona_id,
                'celula_id' => $destino->id,
                'fecha_inicio' => $fecha,
                'estado' => 1,
                'observaciones' => $motivo,
            ]);

            $this->registrarMovimiento($integrante->persona_id, $integrante->celula_id, $destino->id, 'TRASLADO', $fecha, $motivo);
            $this->asegurarMinisterio($integrante->persona_id, $destino, $fecha);
        });
    }

    /**
     * Agrega una persona como tutor o timoneo de la célula (la cantidad es libre).
     * Si se indica $reemplaza, ese responsable sale del cargo y pasa al historial.
     */
    public function asignarResponsable(Celula $celula, string $cargo, Persona $persona, string $fecha, ?string $motivo, ?CelulaResponsable $reemplaza = null): void
    {
        if (! isset(Celula::CARGOS[$cargo])) {
            throw ValidationException::withMessages(['cargo' => 'Cargo no válido.']);
        }

        DB::transaction(function () use ($celula, $cargo, $persona, $fecha, $motivo, $reemplaza) {
            $activos = $celula->responsablesActivos()->lockForUpdate()->get();

            $yaEsta = $activos->first(fn ($r) => $r->persona_id === $persona->id && $r->id !== $reemplaza?->id);
            if ($yaEsta) {
                throw ValidationException::withMessages([
                    'persona_id' => "{$persona->nombre_completo} ya es {$yaEsta->puesto} de esta célula.",
                ]);
            }

            if ($reemplaza) {
                if ($reemplaza->persona_id === $persona->id) {
                    throw ValidationException::withMessages(['persona_id' => 'Elige una persona distinta a la actual.']);
                }
                $this->cerrarResponsable($reemplaza, $fecha, $motivo ?: "Reemplazado por {$persona->nombre_completo}");
            }

            // "numero" solo guarda el orden dentro del cargo.
            $numero = $reemplaza?->numero ?? ((int) $activos->where('cargo', $cargo)->max('numero') + 1);

            CelulaResponsable::create([
                'celula_id' => $celula->id,
                'persona_id' => $persona->id,
                'cargo' => $cargo,
                'numero' => $numero,
                'fecha_inicio' => $fecha,
                'estado' => 1,
                'observaciones' => $motivo,
            ]);

            $this->asegurarMinisterio($persona->id, $celula, $fecha);
        });
    }

    /** Quita a la persona del cargo (pasa al historial). */
    public function quitarResponsable(CelulaResponsable $responsable, string $fecha, ?string $motivo): void
    {
        DB::transaction(fn () => $this->cerrarResponsable($responsable, $fecha, $motivo));
    }

    private function cerrarResponsable(CelulaResponsable $responsable, string $fecha, ?string $motivo): void
    {
        if ($fecha < $responsable->fecha_inicio->toDateString()) {
            throw ValidationException::withMessages([
                'fecha' => 'La fecha no puede ser anterior al inicio del cargo (' . $responsable->fecha_inicio->format('d/m/Y') . ').',
            ]);
        }

        $responsable->update(['fecha_fin' => $fecha, 'estado' => 0]);

        CelulaResponsableHistorial::create([
            'celula_id' => $responsable->celula_id,
            'persona_id' => $responsable->persona_id,
            'cargo' => $responsable->cargo,
            'numero' => $responsable->numero,
            'fecha_inicio' => $responsable->fecha_inicio,
            'fecha_fin' => $fecha,
            'motivo' => $motivo,
            'usuario_registro_id' => Auth::id(),
        ]);
    }

    /**
     * Si la persona aún no pertenece al ministerio de la célula, se le agrega.
     * No le quita otros ministerios.
     */
    private function asegurarMinisterio(int $personaId, Celula $celula, string $fecha): void
    {
        if ($celula->ministerio_id) {
            $this->ministerios->asegurar(Persona::withTrashed()->findOrFail($personaId), (int) $celula->ministerio_id, $fecha, "Al ingresar a la célula {$celula->nombre}");
        }
    }

    private function validarFechaFin(CelulaIntegrante $integrante, string $fecha): void
    {
        if ($fecha < $integrante->fecha_inicio->toDateString()) {
            throw ValidationException::withMessages([
                'fecha' => 'La fecha no puede ser anterior a su ingreso (' . $integrante->fecha_inicio->format('d/m/Y') . ').',
            ]);
        }
    }

    private function registrarMovimiento(int $personaId, ?int $anterior, ?int $nueva, string $accion, string $fecha, ?string $motivo): void
    {
        CelulaHistorial::create([
            'persona_id' => $personaId,
            'celula_anterior_id' => $anterior,
            'celula_nueva_id' => $nueva,
            'tipo_accion' => $accion,
            'fecha_movimiento' => $fecha,
            'motivo' => $motivo,
            'usuario_registro_id' => Auth::id(),
        ]);
    }
}

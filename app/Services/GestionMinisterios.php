<?php

namespace App\Services;

use App\Models\Persona;
use Illuminate\Support\Facades\DB;

/**
 * Pertenencia de personas a ministerios (tabla persona_ministerio).
 * Nunca se borran filas: al salir de un ministerio se cierra con fecha_fin,
 * así queda la historia de en qué ministerios estuvo cada persona.
 */
class GestionMinisterios
{
    /**
     * Deja a la persona exactamente en los ministerios indicados.
     * Cierra los que ya no están y abre los nuevos.
     *
     * @param  int[]  $ministerioIds
     */
    public function sincronizar(Persona $persona, array $ministerioIds, ?string $fecha = null): void
    {
        $fecha ??= now()->toDateString();
        $deseados = collect($ministerioIds)->map(fn ($id) => (int) $id)->filter()->unique();

        DB::transaction(function () use ($persona, $deseados, $fecha) {
            $activos = $this->activos($persona);

            // Salen
            DB::table('persona_ministerio')
                ->whereIn('id', $activos->reject(fn ($fila) => $deseados->contains($fila->ministerio_id))->pluck('id'))
                ->update(['estado' => 0, 'fecha_fin' => $fecha]);

            // Entran
            foreach ($deseados->diff($activos->pluck('ministerio_id')) as $ministerioId) {
                $this->abrir($persona->id, $ministerioId, $fecha);
            }
        });
    }

    /** Agrega el ministerio si la persona aún no está en él (no quita ninguno). */
    public function asegurar(Persona $persona, int $ministerioId, ?string $fecha = null, ?string $observaciones = null): bool
    {
        if ($this->activos($persona)->contains('ministerio_id', $ministerioId)) {
            return false;
        }

        $this->abrir($persona->id, $ministerioId, $fecha ?? now()->toDateString(), $observaciones);

        return true;
    }

    private function activos(Persona $persona)
    {
        return DB::table('persona_ministerio')
            ->where('persona_id', $persona->id)
            ->where('estado', 1)
            ->whereNull('fecha_fin')
            ->lockForUpdate()
            ->get(['id', 'ministerio_id']);
    }

    private function abrir(int $personaId, int $ministerioId, string $fecha, ?string $observaciones = null): void
    {
        DB::table('persona_ministerio')->insert([
            'persona_id' => $personaId,
            'ministerio_id' => $ministerioId,
            'fecha_inicio' => $fecha,
            'estado' => 1,
            'observaciones' => $observaciones,
        ]);
    }
}

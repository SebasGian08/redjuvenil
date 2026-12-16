<?php

namespace App\Services;

use App\Models\Persona;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Cumpleaños de personas activas (hoy y próximos días).
 * Quien nació un 29 de febrero se saluda el 28 en los años no bisiestos.
 */
class Cumpleanos
{
    /** Resultado por petición, para no repetir la consulta. */
    private array $cache = [];

    /**
     * Personas que cumplen años desde hoy hasta dentro de $dias días.
     * Cada persona trae: fecha_cumple (Carbon), dias_faltan (0 = hoy) y edad_cumple.
     */
    public function proximos(int $dias = 7): Collection
    {
        if (isset($this->cache[$dias])) {
            return $this->cache[$dias];
        }

        $hoy = Carbon::today();

        // Fechas (mm-dd) del rango; el 28/02 de años no bisiestos incluye a los del 29/02
        $porMesDia = [];
        for ($i = 0; $i <= $dias; $i++) {
            $fecha = $hoy->copy()->addDays($i);
            $porMesDia[$fecha->format('m-d')] = $fecha;
            if ($fecha->format('m-d') === '02-28' && ! $fecha->isLeapYear()) {
                $porMesDia['02-29'] = $fecha;
            }
        }

        return $this->cache[$dias] = Persona::query()
            ->with('ministeriosActivos:id,codigo,nombre')
            ->where('estado', 1)
            ->whereNotNull('fecha_nacimiento')
            ->whereIn(\DB::raw("DATE_FORMAT(fecha_nacimiento, '%m-%d')"), array_keys($porMesDia))
            ->get()
            ->map(function (Persona $p) use ($porMesDia, $hoy) {
                $fecha = $porMesDia[$p->fecha_nacimiento->format('m-d')];
                $p->fecha_cumple = $fecha;
                $p->dias_faltan = (int) $hoy->diffInDays($fecha);
                $p->edad_cumple = $fecha->year - $p->fecha_nacimiento->year;

                return $p;
            })
            ->sortBy([['dias_faltan', 'asc'], ['nombres', 'asc']])
            ->values();
    }

    public function hoy(): Collection
    {
        return $this->proximos()->where('dias_faltan', 0)->values();
    }

    /** Texto corto: "Hoy", "Mañana", "En 3 días". */
    public static function cuando(int $dias): string
    {
        return match ($dias) {
            0 => 'Hoy',
            1 => 'Mañana',
            default => "En {$dias} días",
        };
    }
}

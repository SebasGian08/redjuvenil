<?php

namespace App\Http\Controllers;

use App\Models\CensoRegistro;
use App\Services\GestionCenso;
use Illuminate\Http\Request;

/** Formulario público del censo (sin iniciar sesión). */
class CensoController extends Controller
{
    public function create(GestionCenso $censo)
    {
        return view('censo.publico', ['registro' => new CensoRegistro(), 'redes' => $censo->redes()]);
    }

    public function store(Request $request, GestionCenso $censo)
    {
        // Campo trampa oculto: solo lo llenan los robots
        if ($request->filled('sitio_web')) {
            return redirect()->route('censo.gracias');
        }

        $datos = $censo->validar($request);
        $request->validate(['acepta' => ['accepted']], ['acepta.accepted' => 'Debes autorizar el uso de tus datos para enviar el formulario.']);

        CensoRegistro::create($datos);

        return redirect()->route('censo.gracias');
    }

    public function gracias()
    {
        return view('censo.gracias');
    }
}

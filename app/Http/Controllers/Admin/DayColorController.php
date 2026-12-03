<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SetFinalDecision;
use App\Enums\VoteColor;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * El super admin fija o corrige el color de cualquier jornada, haya votos o no.
 * Se guarda como decisión final, así que manda sobre los votos en el semáforo,
 * los indicadores y el resumen de WhatsApp.
 */
class DayColorController extends Controller
{
    public function update(Request $request, SetFinalDecision $setFinalDecision): RedirectResponse
    {
        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
            'color' => ['required', Rule::enum(VoteColor::class)],
        ]);

        $setFinalDecision->handle($request->user(), $validated['fecha'], VoteColor::from($validated['color']));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Color del día guardado.']);

        return back();
    }

    public function destroy(Request $request, SetFinalDecision $setFinalDecision): RedirectResponse
    {
        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
        ]);

        $setFinalDecision->handle($request->user(), $validated['fecha'], null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se quitó el color fijo: el día vuelve a calcularse con los votos.']);

        return back();
    }
}

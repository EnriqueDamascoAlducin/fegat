<?php

namespace App\Http\Controllers;

use App\Actions\SetFinalDecision;
use App\Enums\VoteColor;
use App\Services\Semaphore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DecisionController extends Controller
{
    /**
     * Fija (o cambia) el color que se publica para la jornada vigente.
     * A diferencia del voto de las empresas, no depende del horario de votación.
     */
    public function store(Request $request, Semaphore $semaphore, SetFinalDecision $setFinalDecision): RedirectResponse
    {
        abort_unless($request->user()->isDecider(), 403);

        $validated = $request->validate([
            'color' => ['required', Rule::enum(VoteColor::class)],
        ]);

        $setFinalDecision->handle($request->user(), $semaphore->session()['flight_date'], VoteColor::from($validated['color']));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Decisión publicada.']);

        return back();
    }

    /**
     * Retira la decisión: el semáforo vuelve a calcularse con los votos.
     */
    public function destroy(Request $request, Semaphore $semaphore, SetFinalDecision $setFinalDecision): RedirectResponse
    {
        abort_unless($request->user()->isDecider(), 403);

        $setFinalDecision->handle($request->user(), $semaphore->session()['flight_date'], null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Decisión retirada.']);

        return back();
    }
}

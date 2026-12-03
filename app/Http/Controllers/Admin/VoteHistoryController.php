<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinalDecision;
use App\Models\FinalDecisionChange;
use App\Models\VoteChange;
use App\Models\VotingSetting;
use App\Services\Semaphore;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoteHistoryController extends Controller
{
    /**
     * Bitácora de una jornada: votos de las empresas y decisiones finales.
     */
    public function __invoke(Request $request, Semaphore $semaphore): Response
    {
        $validated = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $validated['fecha'] ?? $semaphore->session()['flight_date'];

        $votes = VoteChange::query()
            ->with('company:id,name')
            ->where('flight_date', $date)
            ->get()
            ->map(fn (VoteChange $change) => [
                'id' => 'voto-'.$change->id,
                'is_decision' => false,
                'company' => $change->company->name,
                'user_name' => $change->user_name,
                'channel' => $change->channel,
                'from_color' => $change->from_color?->value,
                'to_color' => $change->to_color->value,
                'at' => $change->created_at,
            ]);

        $decisions = FinalDecisionChange::query()
            ->where('flight_date', $date)
            ->get()
            ->map(fn (FinalDecisionChange $change) => [
                'id' => 'decision-'.$change->id,
                'is_decision' => true,
                'company' => 'Decisión final',
                'user_name' => $change->user_name,
                'channel' => null,
                'from_color' => $change->from_color?->value,
                'to_color' => $change->to_color?->value,
                'at' => $change->created_at,
            ]);

        $counts = $semaphore->counts($date);
        $decision = FinalDecision::query()->with('user:id,name')->where('flight_date', $date)->first();

        return Inertia::render('admin/history', [
            'date' => $date,
            'counts' => $counts,
            // Color con el que queda el día: el fijado a mano o, si no hay, el que dan los votos.
            'dayColor' => [
                'status' => $decision?->color->value ?? $semaphore->decide($counts, VotingSetting::current()->min_votes),
                'fixed' => $decision?->color->value,
                'fixed_by' => $decision?->user?->name,
                'fixed_at' => $decision?->updated_at?->format('d/m/Y H:i'),
            ],
            'changes' => $votes->concat($decisions)
                ->sortByDesc('at')
                ->values()
                ->map(fn (array $row) => [...$row, 'at' => $row['at']?->format('H:i:s')]),
        ]);
    }
}

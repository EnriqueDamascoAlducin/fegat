<?php

namespace App\Actions;

use App\Enums\VoteColor;
use App\Models\FinalDecision;
use App\Models\FinalDecisionChange;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Fija, cambia o retira el color final de una jornada y deja el cambio en la
 * bitácora. Lo usan el decisor (jornada vigente) y el super admin (cualquier día).
 */
class SetFinalDecision
{
    /**
     * @param  string  $flightDate  Fecha de vuelo Y-m-d.
     * @param  VoteColor|null  $color  null retira el color fijo: el día vuelve a calcularse con los votos.
     */
    public function handle(User $user, string $flightDate, ?VoteColor $color): void
    {
        DB::transaction(function () use ($user, $flightDate, $color) {
            $decision = FinalDecision::query()->where('flight_date', $flightDate)->lockForUpdate()->first();
            $previous = $decision?->color;

            if ($previous === $color) {
                return;
            }

            if ($color === null) {
                $decision->delete();
            } elseif ($decision) {
                $decision->update(['color' => $color, 'user_id' => $user->id]);
            } else {
                FinalDecision::query()->create(['flight_date' => $flightDate, 'color' => $color, 'user_id' => $user->id]);
            }

            FinalDecisionChange::query()->create([
                'flight_date' => $flightDate,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'from_color' => $previous,
                'to_color' => $color,
            ]);
        });
    }
}

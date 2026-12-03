<?php

namespace Tests\Feature;

use App\Models\FinalDecision;
use App\Models\FinalDecisionChange;
use App\Models\User;
use App\Models\VotingSetting;
use App\Services\SemaphoreHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DayColorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        VotingSetting::current()->update(['min_votes' => 2, 'opens_at' => '05:00', 'closes_at' => '07:00']);
        $this->travelTo('2026-10-12 06:00');
    }

    public function test_the_super_admin_can_set_the_color_of_a_past_day_without_votes()
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->put(route('admin.day-color.update'), ['fecha' => '2026-10-01', 'color' => 'red'])
            ->assertSessionHasNoErrors();

        $this->assertSame('red', FinalDecision::query()->where('flight_date', '2026-10-01')->first()->color->value);
        $this->assertDatabaseHas('final_decision_changes', ['user_id' => $admin->id, 'from_color' => null, 'to_color' => 'red']);

        $day = collect(app(SemaphoreHistory::class)->between('2026-10-01', '2026-10-01'))->first();
        $this->assertSame(['red', true, 0], [$day['status'], $day['decided'], $day['votes']]);
    }

    public function test_the_fixed_color_overrides_the_votes_and_can_be_changed_and_removed()
    {
        foreach (['green', 'green', 'green'] as $color) {
            $this->actingAs(User::factory()->forCompany()->create())->post(route('votes.store'), ['color' => $color]);
        }

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->put(route('admin.day-color.update'), ['fecha' => '2026-10-12', 'color' => 'yellow']);
        $this->actingAs($admin)->put(route('admin.day-color.update'), ['fecha' => '2026-10-12', 'color' => 'red']);

        $this->actingAs($admin)->get(route('admin.history', ['fecha' => '2026-10-12']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dayColor.status', 'red')
                ->where('dayColor.fixed', 'red')
                ->where('dayColor.fixed_by', $admin->name));

        $this->actingAs($admin)->delete(route('admin.day-color.destroy', ['fecha' => '2026-10-12']))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('final_decisions', ['flight_date' => '2026-10-12']);
        $this->assertSame(3, FinalDecisionChange::query()->count());

        $this->actingAs($admin)->get(route('admin.history', ['fecha' => '2026-10-12']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dayColor.status', 'green')
                ->where('dayColor.fixed', null));
    }

    public function test_only_the_super_admin_can_set_a_day_color()
    {
        foreach ([User::factory()->decider()->create(), User::factory()->forCompany()->create()] as $user) {
            $this->actingAs($user)
                ->put(route('admin.day-color.update'), ['fecha' => '2026-10-01', 'color' => 'red'])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('final_decisions', 0);
    }

    public function test_the_date_and_color_are_validated()
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->put(route('admin.day-color.update'), ['fecha' => '01/10/2026', 'color' => 'blue'])
            ->assertSessionHasErrors(['fecha', 'color']);
    }
}

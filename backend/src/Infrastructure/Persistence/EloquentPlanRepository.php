<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\PlanRepository;
use DateTimeImmutable;
use Domain\Plan\Plan;
use Domain\Plan\PlannedRecipe;
use Domain\Shared\NotFound;
use Illuminate\Support\Facades\DB;
use Infrastructure\Persistence\Eloquent\PlanModel;

final class EloquentPlanRepository implements PlanRepository
{
    public function all(): array
    {
        return PlanModel::with('entries')->orderByDesc('id')->get()->map($this->toDomain(...))->all();
    }

    public function get(int $id): Plan
    {
        $model = PlanModel::with('entries')->find($id) ?? throw new NotFound("Plan {$id} nicht gefunden");

        return $this->toDomain($model);
    }

    public function save(Plan $plan): Plan
    {
        return DB::transaction(function () use ($plan) {
            $model = $plan->id === null
                ? new PlanModel(['created_at' => new DateTimeImmutable])
                : PlanModel::findOrFail($plan->id);
            $model->fill(['name' => $plan->name])->save();

            $model->entries()->delete();
            foreach ($plan->entries as $entry) {
                $model->entries()->create([
                    'recipe_id' => $entry->recipeId,
                    'portions' => $entry->portions,
                    'day_from' => $entry->dayFrom,
                    'day_to' => $entry->dayTo,
                    'substitutions' => $entry->substitutions,
                ]);
            }

            return $this->get($model->id);
        });
    }

    public function delete(int $id): void
    {
        PlanModel::destroy($id);
    }

    private function toDomain(PlanModel $model): Plan
    {
        $entries = $model->entries->map(fn ($e) => new PlannedRecipe(
            $e->recipe_id, $e->portions, $e->day_from, $e->day_to, $e->substitutions,
        ))->all();

        return new Plan($model->id, $model->name, $entries, $model->created_at);
    }
}

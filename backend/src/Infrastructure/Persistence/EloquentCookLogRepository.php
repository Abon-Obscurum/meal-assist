<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\CookLogRepository;
use Domain\Cooking\CookLog;
use Infrastructure\Persistence\Eloquent\CookLogModel;

final class EloquentCookLogRepository implements CookLogRepository
{
    public function add(CookLog $log): CookLog
    {
        $model = CookLogModel::create([
            'recipe_id' => $log->recipeId,
            'cooked_at' => $log->cookedAt,
            'rating' => $log->rating,
            'note' => $log->note,
            'actual_portions' => $log->actualPortions,
            'actual_keeps_days' => $log->actualKeepsDays,
        ]);

        return $this->toDomain($model);
    }

    public function forRecipe(int $recipeId): array
    {
        return CookLogModel::where('recipe_id', $recipeId)->orderByDesc('cooked_at')->get()
            ->map($this->toDomain(...))->all();
    }

    private function toDomain(CookLogModel $m): CookLog
    {
        return new CookLog($m->id, $m->recipe_id, $m->cooked_at, $m->rating, $m->note, $m->actual_portions, $m->actual_keeps_days);
    }
}

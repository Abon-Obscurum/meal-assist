<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\CookLogRepository;
use Application\Ports\RecipeRepository;
use Domain\Cooking\CookLog;

final class LogCooking
{
    public function __construct(
        private readonly RecipeRepository $recipes,
        private readonly CookLogRepository $logs,
    ) {}

    /** @return array{log: CookLog, suggestions: array<string, int>} */
    public function __invoke(CookLog $log): array
    {
        $recipe = $this->recipes->get($log->recipeId);
        $log = $this->logs->add($log);
        $this->recipes->save($recipe->cooked($log->cookedAt, $log->rating));

        // Werte lernen: nur vorschlagen, nie selbst ändern
        $suggestions = [];
        if ($log->actualPortions !== null && $log->actualPortions !== $recipe->servings) {
            $suggestions['servings'] = $log->actualPortions;
        }
        if ($log->actualKeepsDays !== null && $log->actualKeepsDays !== $recipe->keepsDays) {
            $suggestions['keeps_days'] = $log->actualKeepsDays;
        }

        return ['log' => $log, 'suggestions' => $suggestions];
    }

    /** @return list<CookLog> */
    public function history(int $recipeId): array
    {
        $this->recipes->get($recipeId);

        return $this->logs->forRecipe($recipeId);
    }
}

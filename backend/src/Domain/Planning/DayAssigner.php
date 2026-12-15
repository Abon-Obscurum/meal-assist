<?php

declare(strict_types=1);

namespace Domain\Planning;

use Domain\Plan\PlannedRecipe;
use Domain\Recipe\Catalog;
use InvalidArgumentException;

// Annahme: alles wird an Tag 1 gekocht, kurz Haltbares wird zuerst gegessen.
final class DayAssigner
{
    public function __construct(private readonly Catalog $catalog) {}

    /**
     * @param  list<PlannedRecipe>  $entries
     * @return list<DayAssignment>
     */
    public function assign(array $entries, int $portionsPerDay = 1): array
    {
        if ($portionsPerDay < 1) {
            throw new InvalidArgumentException('Portionen pro Tag müssen >= 1 sein');
        }
        usort($entries, fn (PlannedRecipe $a, PlannedRecipe $b) => $this->catalog->recipe($a->recipeId)->keepsDays
            <=> $this->catalog->recipe($b->recipeId)->keepsDays);

        $day = 1;
        $result = [];
        foreach ($entries as $entry) {
            $recipe = $this->catalog->recipe($entry->recipeId);
            $to = $day + (int) ceil($entry->portions / $portionsPerDay) - 1;
            $hint = $to <= $recipe->keepsDays ? null : ($recipe->freezable ? 'freeze' : 'expires');
            $result[] = new DayAssignment(
                new PlannedRecipe($entry->recipeId, $entry->portions, $day, $to, $entry->substitutions),
                $hint,
            );
            $day = $to + 1;
        }

        return $result;
    }
}

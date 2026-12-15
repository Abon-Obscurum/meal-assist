<?php

declare(strict_types=1);

namespace Domain\Planning;

use DateTimeImmutable;
use Domain\Ingredient\SubstitutionQuality;
use Domain\Recipe\Catalog;
use Domain\Recipe\Recipe;
use Domain\Recipe\Role;

final class RecipeScorer
{
    private const PENALTY_SAME_SAUCE = 0.5;

    private const PENALTY_NO_VEG = 0.5;

    private const PENALTY_RECENT = 0.5;

    private const RECENT_DAYS = 14;

    private const PENALTY_SUBSTITUTE = ['equal' => 0.05, 'acceptable' => 0.15];

    public function __construct(private readonly Catalog $catalog) {}

    // Bewertet Original und Ersatz-Variante, gibt die bessere zurück.
    public function score(Recipe $recipe, PlanContext $context, Weights $weights, DateTimeImmutable $now): Suggestion
    {
        $best = $this->evaluate($recipe, $context, $weights, $now, []);
        $substitutions = $this->proposeSubstitutions($recipe, $context);
        if ($substitutions === []) {
            return $best;
        }
        $variant = $this->evaluate($recipe, $context, $weights, $now, $substitutions);

        return $variant->score > $best->score ? $variant : $best;
    }

    /** @return list<Substitution> nur Ersatz, der einen Einkauf spart */
    private function proposeSubstitutions(Recipe $recipe, PlanContext $context): array
    {
        $result = [];
        foreach (array_keys($this->catalog->requirements($recipe, $recipe->servings)) as $id) {
            $ingredient = $this->catalog->ingredient($id);
            if ($ingredient->substitutionGroupId === null || isset($context->available[$id]) || $context->ignores($id)) {
                continue;
            }
            $best = null;
            foreach ($this->catalog->groupMembers($ingredient->substitutionGroupId) as $other) {
                if ($other->id === $id || ! isset($context->available[$other->id])
                    || $other->primaryDimension !== $ingredient->primaryDimension) {
                    continue;
                }
                if ($best === null || $other->substitutionQuality === SubstitutionQuality::Equal) {
                    $best = $other;
                }
            }
            if ($best !== null) {
                $result[] = new Substitution($id, $best->id, $best->substitutionQuality);
            }
        }

        return $result;
    }

    /** @param list<Substitution> $substitutions */
    private function evaluate(Recipe $recipe, PlanContext $context, Weights $weights, DateTimeImmutable $now, array $substitutions): Suggestion
    {
        $map = [];
        $substitutePenalty = 0.0;
        foreach ($substitutions as $s) {
            $map[$s->fromId] = $s->toId;
            $substitutePenalty += self::PENALTY_SUBSTITUTE[$s->quality->value];
        }

        $total = $shared = $used = 0.0;
        foreach ($this->catalog->requirements($recipe, $recipe->servings) as $id => $amount) {
            $id = $map[$id] ?? $id;
            if ($context->ignores($id)) {
                continue;
            }
            $ingredient = $this->catalog->ingredient($id);
            $grams = $ingredient->approximateGrams($amount);
            $total += $grams;
            if (isset($context->available[$id])) {
                $shared += $grams;
            }
            $used += $ingredient->approximateGrams(min($amount, $context->leftovers[$id] ?? 0.0));
        }

        $components = [];
        foreach ($recipe->items as $item) {
            if ($item->isComponent()) {
                $components[$item->componentId] = true;
            }
        }

        $breakdown = [
            'protein' => $weights->protein * (array_intersect($context->proteinKeys($recipe), array_keys($context->proteins)) === [] ? 0 : 1),
            'shopping' => $weights->shopping * ($total > 0 ? $shared / $total : 0),
            'prep' => $weights->prep * ($components === [] ? 0 : count(array_intersect_key($components, $context->components)) / count($components)),
            'leftovers' => $weights->leftovers * ($total > 0 ? $used / $total : 0),
            'rating' => $weights->rating * (($recipe->ratingAvg ?? 2.5) / 5),
        ];

        if (array_intersect($context->sauceKeys($recipe), array_keys($context->sauces)) !== []) {
            $breakdown['same_sauce'] = -self::PENALTY_SAME_SAUCE;
        }
        if (! $this->hasVegetables($recipe)) {
            $breakdown['no_veg'] = -self::PENALTY_NO_VEG;
        }
        if ($recipe->lastCookedAt !== null && $recipe->lastCookedAt > $now->modify('-'.self::RECENT_DAYS.' days')) {
            $breakdown['recently_cooked'] = -self::PENALTY_RECENT;
        }
        if ($substitutePenalty > 0) {
            $breakdown['substitution'] = -$substitutePenalty;
        }

        return new Suggestion($recipe, (float) array_sum($breakdown), $breakdown, $substitutions);
    }

    private function hasVegetables(Recipe $recipe): bool
    {
        foreach ($recipe->items as $item) {
            if ($item->role === Role::Veg) {
                return true;
            }
        }
        foreach ($this->catalog->resolve($recipe, $recipe->servings) as $line) {
            if ($line['role'] === Role::Veg) {
                return true;
            }
        }

        return false;
    }
}

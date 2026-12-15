<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\IngredientRepository;
use Application\Ports\RecipeSource;
use Domain\Ingredient\IngredientLineParser;
use Domain\Ingredient\IngredientMatcher;

// Liefert nur eine Vorschau, gespeichert wird erst nach Bestätigung.
final class ImportRecipe
{
    public function __construct(
        private readonly RecipeSource $source,
        private readonly IngredientRepository $ingredients,
    ) {}

    /**
     * @return array{
     *     name: string,
     *     servings: int|null,
     *     source_url: string,
     *     steps: string|null,
     *     items: list<array{line: string, name: string, amount: float|null, unit: string|null, ingredient_id: int|null}>
     * }
     */
    public function preview(string $url): array
    {
        $recipe = $this->source->fetch($url);
        $parser = new IngredientLineParser;
        $matcher = new IngredientMatcher($this->ingredients->all());

        $items = array_map(function (string $line) use ($parser, $matcher) {
            $parsed = $parser->parse($line);

            return [
                'line' => $line,
                'name' => $parsed->name,
                'amount' => $parsed->amount,
                'unit' => $parsed->unit,
                'ingredient_id' => $matcher->match($parsed->name)?->id,
            ];
        }, $recipe->ingredientLines);

        return [
            'name' => $recipe->name,
            'servings' => $recipe->servings,
            'source_url' => $url,
            'steps' => $recipe->steps,
            'items' => $items,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanSlotResource;
use App\Http\Resources\SuggestionResource;
use Application\UseCases\SuggestPlan;
use DateTimeImmutable;
use Domain\Planning\Weights;
use Illuminate\Http\Request;

class PlannerController extends Controller
{
    public const RULES = [
        'portions' => 'required|integer|min:1|max:100',
        'recipe_ids' => 'array',
        'recipe_ids.*' => 'integer',
        'weights' => 'array',
        'weights.protein' => 'numeric|min:0',
        'weights.shopping' => 'numeric|min:0',
        'weights.prep' => 'numeric|min:0',
        'weights.leftovers' => 'numeric|min:0',
        'weights.rating' => 'numeric|min:0',
    ];

    public function __construct(private readonly SuggestPlan $suggest) {}

    public function week(Request $request)
    {
        $data = $request->validate(self::RULES + [
            'count' => 'required|integer|min:1|max:21',
            'ingredient_ids' => 'array',
            'ingredient_ids.*' => 'integer',
        ]);

        return PlanSlotResource::collection($this->suggest->week(
            (int) $data['count'],
            (int) $data['portions'],
            $this->weights($data),
            $this->ints($data['recipe_ids'] ?? []),
            $this->ints($data['ingredient_ids'] ?? []),
            new DateTimeImmutable,
        ));
    }

    // "Habe X gesehen"
    public function suggestions(Request $request)
    {
        $data = $request->validate(self::RULES + [
            'ingredient_ids' => 'required|array|min:1',
            'ingredient_ids.*' => 'integer',
        ]);

        return SuggestionResource::collection($this->suggest->forIngredients(
            $this->ints($data['ingredient_ids']),
            $this->ints($data['recipe_ids'] ?? []),
            (int) $data['portions'],
            $this->weights($data),
            new DateTimeImmutable,
        ));
    }

    private function weights(array $data): Weights
    {
        $known = array_intersect_key($data['weights'] ?? [], array_flip(['protein', 'shopping', 'prep', 'leftovers', 'rating']));

        return new Weights(...array_map(floatval(...), $known));
    }

    private function ints(array $values): array
    {
        return array_map(intval(...), array_values($values));
    }
}

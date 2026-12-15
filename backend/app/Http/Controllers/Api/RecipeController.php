<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveRecipeRequest;
use App\Http\Resources\RecipeResource;
use Application\UseCases\ManageRecipes;
use Domain\Recipe\Recipe;
use Domain\Recipe\RecipeItem;
use Domain\Recipe\RecipeType;
use Domain\Recipe\Role;
use Domain\Shared\Quantity;
use Domain\Shared\Units;

class RecipeController extends Controller
{
    public function __construct(private readonly ManageRecipes $recipes) {}

    public function index()
    {
        return RecipeResource::collection($this->recipes->all());
    }

    public function show(int $recipe)
    {
        return new RecipeResource($this->recipes->get($recipe));
    }

    public function store(SaveRecipeRequest $request)
    {
        $saved = $this->recipes->save($this->fromRequest($request, null));

        return (new RecipeResource($saved))->response()->setStatusCode(201);
    }

    public function update(SaveRecipeRequest $request, int $recipe)
    {
        return new RecipeResource($this->recipes->save($this->fromRequest($request, $recipe)));
    }

    public function destroy(int $recipe)
    {
        $this->recipes->delete($recipe);

        return response()->noContent();
    }

    private function fromRequest(SaveRecipeRequest $request, ?int $id): Recipe
    {
        $data = $request->validated();

        $items = array_map(function (array $item) {
            $role = Role::from($item['role'] ?? 'other');
            $optional = (bool) ($item['optional'] ?? false);

            return isset($item['component_id'])
                ? RecipeItem::component((int) $item['component_id'], (float) $item['amount'], $role, $optional)
                : RecipeItem::ingredient((int) $item['ingredient_id'], new Quantity((float) $item['amount'], Units::get($item['unit'])), $role, $optional);
        }, array_values($data['items']));

        return new Recipe(
            $id,
            $data['name'],
            RecipeType::from($data['type']),
            (int) $data['servings'],
            $items,
            (int) $data['keeps_days'],
            (bool) ($data['freezable'] ?? false),
            $data['source_url'] ?? null,
            $data['steps'] ?? null,
        );
    }
}

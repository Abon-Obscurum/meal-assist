<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeResource;
use Application\UseCases\ManageRecipes;
use Domain\Recipe\Recipe;
use Domain\Recipe\RecipeItem;
use Domain\Recipe\RecipeType;
use Domain\Recipe\Role;
use Domain\Shared\Quantity;
use Domain\Shared\Units;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function store(Request $request)
    {
        $saved = $this->recipes->save($this->fromRequest($request, null));

        return (new RecipeResource($saved))->response()->setStatusCode(201);
    }

    public function update(Request $request, int $recipe)
    {
        return new RecipeResource($this->recipes->save($this->fromRequest($request, $recipe)));
    }

    public function destroy(int $recipe)
    {
        $this->recipes->delete($recipe);

        return response()->noContent();
    }

    private function fromRequest(Request $request, ?int $id): Recipe
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::enum(RecipeType::class)],
            'servings' => 'required|integer|min:1|max:100',
            'keeps_days' => 'required|integer|min:1|max:365',
            'freezable' => 'boolean',
            'source_url' => 'nullable|url:http,https|max:2048',
            'steps' => 'nullable|string|max:20000',
            'items' => 'required|array|min:1',
            'items.*.ingredient_id' => 'required_without:items.*.component_id|prohibits:items.*.component_id|integer',
            'items.*.component_id' => 'integer',
            'items.*.amount' => 'required|numeric|gt:0',
            'items.*.unit' => ['required_with:items.*.ingredient_id', IngredientController::UNITS],
            'items.*.role' => [Rule::enum(Role::class)],
            'items.*.optional' => 'boolean',
        ]);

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

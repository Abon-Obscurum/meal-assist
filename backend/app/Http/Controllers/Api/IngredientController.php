<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveIngredientRequest;
use App\Http\Resources\IngredientResource;
use Application\UseCases\ManageIngredients;
use Application\UseCases\MergeIngredients;
use Domain\Ingredient\Category;
use Domain\Ingredient\Ingredient;
use Domain\Ingredient\SubstitutionQuality;
use Domain\Ingredient\UnitConversion;
use Domain\Shared\Dimension;
use Domain\Shared\Units;
use Illuminate\Http\Request;

class IngredientController extends Controller
{
    public const UNITS = 'in:g,kg,prise,ml,l,tl,el,tasse,stk';

    public function __construct(private readonly ManageIngredients $ingredients) {}

    public function index()
    {
        return IngredientResource::collection($this->ingredients->all());
    }

    public function show(int $ingredient)
    {
        return new IngredientResource($this->ingredients->get($ingredient));
    }

    public function store(SaveIngredientRequest $request)
    {
        $saved = $this->ingredients->save($this->fromRequest($request, null));

        return (new IngredientResource($saved))->response()->setStatusCode(201);
    }

    public function update(SaveIngredientRequest $request, int $ingredient)
    {
        $this->ingredients->get($ingredient);

        return new IngredientResource($this->ingredients->save($this->fromRequest($request, $ingredient)));
    }

    public function destroy(int $ingredient)
    {
        $this->ingredients->delete($ingredient);

        return response()->noContent();
    }

    public function merge(Request $request, MergeIngredients $merge, int $ingredient)
    {
        $data = $request->validate(['source_id' => 'required|integer']);

        return new IngredientResource($merge->merge($ingredient, (int) $data['source_id']));
    }

    private function fromRequest(SaveIngredientRequest $request, ?int $id): Ingredient
    {
        $data = $request->validated();

        return new Ingredient(
            $id,
            $data['name'],
            Category::from($data['category']),
            Dimension::from($data['primary_dimension']),
            array_map(fn ($c) => new UnitConversion(Units::get($c['unit']), (float) $c['amount']), array_values($data['conversions'] ?? [])),
            (bool) ($data['is_staple'] ?? false),
            isset($data['substitution_group_id']) ? (int) $data['substitution_group_id'] : null,
            SubstitutionQuality::from($data['substitution_quality'] ?? 'equal'),
            isset($data['package_size']) ? (float) $data['package_size'] : null,
            array_values($data['aliases'] ?? []),
        );
    }
}

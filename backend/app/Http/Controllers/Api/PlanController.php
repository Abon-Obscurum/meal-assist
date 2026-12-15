<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanResource;
use Application\UseCases\ManagePlans;
use Domain\Plan\Plan;
use Domain\Plan\PlannedRecipe;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function __construct(private readonly ManagePlans $plans) {}

    public function index()
    {
        return PlanResource::collection($this->plans->all());
    }

    public function show(int $plan)
    {
        return $this->resource($this->plans->get($plan));
    }

    public function store(Request $request)
    {
        return $this->resource($this->save($request, null))->response()->setStatusCode(201);
    }

    public function update(Request $request, int $plan)
    {
        return $this->resource($this->save($request, $plan));
    }

    public function destroy(int $plan)
    {
        $this->plans->delete($plan);

        return response()->noContent();
    }

    private function resource(Plan $plan): PlanResource
    {
        return (new PlanResource($plan))->additional(['hints' => (object) $this->plans->hints($plan)]);
    }

    private function save(Request $request, ?int $id): Plan
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'portions_per_day' => 'integer|min:1',
            'entries' => 'required|array|min:1',
            'entries.*.recipe_id' => 'required|integer',
            'entries.*.portions' => 'required|integer|min:1|max:100',
            'entries.*.substitutions' => 'array',
            'entries.*.substitutions.*.from_id' => 'required|integer',
            'entries.*.substitutions.*.to_id' => 'required|integer',
        ]);
        $entries = array_map(fn (array $e) => new PlannedRecipe(
            (int) $e['recipe_id'],
            (int) $e['portions'],
            substitutions: array_map(intval(...), array_column($e['substitutions'] ?? [], 'to_id', 'from_id')),
        ), array_values($data['entries']));

        return $this->plans->save(new Plan($id, $data['name'], $entries), (int) ($data['portions_per_day'] ?? 1));
    }
}

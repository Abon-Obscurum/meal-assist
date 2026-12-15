<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PantryItemResource;
use Application\UseCases\ManagePantry;
use DateTimeImmutable;
use Illuminate\Http\Request;

class PantryController extends Controller
{
    public function __construct(private readonly ManagePantry $pantry) {}

    public function index()
    {
        return PantryItemResource::collection($this->pantry->all());
    }

    public function update(Request $request, int $ingredient)
    {
        $data = $request->validate([
            'amount' => 'present|nullable|numeric|gt:0',
            'unit' => ['nullable', IngredientController::UNITS],
            'opened_at' => 'nullable|date',
        ]);
        $item = $this->pantry->put(
            $ingredient,
            isset($data['amount']) ? (float) $data['amount'] : null,
            $data['unit'] ?? null,
            isset($data['opened_at']) ? new DateTimeImmutable($data['opened_at']) : null,
        );

        // immer 200, auch beim ersten Anlegen
        return response()->json(['data' => (new PantryItemResource($item))->resolve($request)]);
    }

    public function destroy(int $ingredient)
    {
        $this->pantry->remove($ingredient);

        return response()->noContent();
    }
}

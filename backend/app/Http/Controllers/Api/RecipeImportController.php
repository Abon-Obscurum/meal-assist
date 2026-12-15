<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Application\UseCases\ImportRecipe;
use Illuminate\Http\Request;

class RecipeImportController extends Controller
{
    /**
     * Rezept-Vorschau von einer URL (speichert nichts)
     *
     * @response array{data: array{name: string, servings: int|null, source_url: string, steps: string|null, items: list<array{line: string, name: string, amount: float|null, unit: string|null, ingredient_id: int|null}>}}
     */
    public function __invoke(Request $request, ImportRecipe $import)
    {
        $data = $request->validate(['url' => 'required|url:http,https|max:2048']);

        return response()->json(['data' => $import->preview($data['url'])]);
    }
}

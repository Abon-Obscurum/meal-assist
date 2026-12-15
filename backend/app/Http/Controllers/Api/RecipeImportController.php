<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Application\UseCases\ImportRecipe;
use Illuminate\Http\Request;

class RecipeImportController extends Controller
{
    public function __invoke(Request $request, ImportRecipe $import)
    {
        $data = $request->validate(['url' => 'required|url:http,https|max:2048']);

        return response()->json(['data' => $import->preview($data['url'])]);
    }
}

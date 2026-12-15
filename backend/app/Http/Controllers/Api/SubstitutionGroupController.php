<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Application\UseCases\ManageSubstitutionGroups;
use Illuminate\Http\Request;

class SubstitutionGroupController extends Controller
{
    public function __construct(private readonly ManageSubstitutionGroups $groups) {}

    public function index()
    {
        return ['data' => $this->groups->all()];
    }

    public function store(Request $request)
    {
        $name = $request->validate(['name' => 'required|string|max:255'])['name'];

        return response()->json(['data' => $this->groups->save(null, $name)], 201);
    }

    public function update(Request $request, int $substitutionGroup)
    {
        $name = $request->validate(['name' => 'required|string|max:255'])['name'];

        return ['data' => $this->groups->save($substitutionGroup, $name)];
    }

    public function destroy(int $substitutionGroup)
    {
        $this->groups->delete($substitutionGroup);

        return response()->noContent();
    }
}

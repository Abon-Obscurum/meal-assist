<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShoppingItemResource;
use App\Http\Resources\ShoppingListResource;
use Application\UseCases\ShoppingLists;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;

class ShoppingListController extends Controller
{
    public function __construct(private readonly ShoppingLists $lists) {}

    public function index()
    {
        return ShoppingListResource::collection($this->lists->all());
    }

    public function show(int $shoppingList)
    {
        return new ShoppingListResource($this->lists->get($shoppingList));
    }

    public function store(int $plan)
    {
        return (new ShoppingListResource($this->lists->generate($plan)))->response()->setStatusCode(201);
    }

    public function checkItem(Request $request, int $shoppingList, int $item)
    {
        $data = $request->validate(['checked' => 'required|boolean', 'updated_at' => 'nullable|date']);
        $zone = new DateTimeZone(config('app.timezone'));
        $now = new DateTimeImmutable('now', $zone);
        $at = isset($data['updated_at']) ? (new DateTimeImmutable($data['updated_at']))->setTimezone($zone) : $now;

        return new ShoppingItemResource($this->lists->check($shoppingList, $item, (bool) $data['checked'], $at, $now));
    }

    public function destroy(int $shoppingList)
    {
        $this->lists->delete($shoppingList);

        return response()->noContent();
    }
}

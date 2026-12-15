<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function signIn(): void
{
    Sanctum::actingAs(User::factory()->create());
}

function makeIngredient(string $name, array $extra = []): int
{
    return test()->postJson('/api/v1/ingredients', [
        'name' => $name, 'category' => 'other', 'primary_dimension' => 'mass', ...$extra,
    ])->assertCreated()->json('data.id');
}

function makeRecipe(string $name, array $items, array $extra = []): int
{
    return test()->postJson('/api/v1/recipes', [
        'name' => $name, 'type' => 'dish', 'servings' => 2, 'keeps_days' => 3, 'items' => $items, ...$extra,
    ])->assertCreated()->json('data.id');
}

function line(int $ingredientId, float $grams, string $role = 'other'): array
{
    return ['ingredient_id' => $ingredientId, 'amount' => $grams, 'unit' => 'g', 'role' => $role];
}

test('ohne Token gibt es 401', function () {
    $this->getJson('/api/v1/recipes')->assertUnauthorized();
});

test('Login liefert ein nutzbares Token', function () {
    User::factory()->create(['email' => 'a@example.com', 'password' => 'geheim123']);

    $token = $this->postJson('/api/v1/login', ['email' => 'a@example.com', 'password' => 'geheim123', 'device_name' => 'test'])
        ->assertOk()->json('token');

    $this->withToken($token)->getJson('/api/v1/recipes')->assertOk();
});

test('falsches Passwort wird abgelehnt', function () {
    User::factory()->create(['email' => 'a@example.com']);

    $this->postJson('/api/v1/login', ['email' => 'a@example.com', 'password' => 'falsch', 'device_name' => 'test'])
        ->assertUnprocessable();
});

test('Ablauf: Zutaten, Rezepte, Planer, Plan, Einkaufsliste, Kochen', function () {
    signIn();
    $group = $this->postJson('/api/v1/substitution-groups', ['name' => 'Geflügel'])->assertCreated()->json('data.id');
    $huhn = makeIngredient('Huhn', ['substitution_group_id' => $group, 'package_size' => 500]);
    $pute = makeIngredient('Pute', ['substitution_group_id' => $group]);
    $brokkoli = makeIngredient('Brokkoli');
    $reis = makeIngredient('Reis');

    $reisBaustein = makeRecipe('Reis gekocht', [line($reis, 300, 'carb')], ['type' => 'component', 'servings' => 4]);
    $a = makeRecipe('Huhn Brokkoli', [
        line($huhn, 300, 'protein'), line($brokkoli, 300, 'veg'),
        ['component_id' => $reisBaustein, 'amount' => 2, 'role' => 'carb'],
    ]);
    $b = makeRecipe('Pute Brokkoli', [line($pute, 300, 'protein'), line($brokkoli, 200, 'veg')]);

    $this->postJson('/api/v1/planner/week', ['count' => 1, 'portions' => 2, 'recipe_ids' => [$a]])
        ->assertOk()
        ->assertJsonPath('data.0.chosen.recipe_id', $b)
        ->assertJsonPath('data.0.chosen.substitutions.0.to_id', $huhn);

    $this->postJson('/api/v1/planner/suggestions', ['ingredient_ids' => [$pute], 'portions' => 2])
        ->assertOk()->assertJsonCount(1, 'data');

    $plan = $this->postJson('/api/v1/plans', ['name' => 'KW 49', 'entries' => [
        ['recipe_id' => $a, 'portions' => 2],
        ['recipe_id' => $b, 'portions' => 2, 'substitutions' => [['from_id' => $pute, 'to_id' => $huhn]]],
    ]])->assertCreated()->assertJsonPath('data.entries.1.day_from', 3)->json('data.id');

    $list = $this->postJson("/api/v1/plans/{$plan}/shopping-list")->assertCreated()->json('data');
    $huhnItem = collect($list['items'])->firstWhere('ingredient_id', $huhn);
    expect($huhnItem['needed'])->toEqual(600)
        ->and($huhnItem['to_buy'])->toEqual(1000)
        ->and(collect($list['items'])->firstWhere('ingredient_id', $pute))->toBeNull();

    // neuere Änderung gewinnt
    $url = "/api/v1/shopping-lists/{$list['id']}/items/{$huhnItem['id']}";
    $this->patchJson($url, ['checked' => true])->assertOk()->assertJsonPath('data.checked', true);
    $this->patchJson($url, ['checked' => false, 'updated_at' => '2000-01-01T00:00:00+01:00'])
        ->assertOk()->assertJsonPath('data.checked', true);

    $this->postJson("/api/v1/recipes/{$a}/cook-logs", ['rating' => 4, 'actual_portions' => 3])
        ->assertCreated()->assertJsonPath('suggestions.servings', 3);

    // Bearbeiten behält die Kochwerte, die Liste bleibt unverändert
    $this->putJson("/api/v1/recipes/{$a}", [
        'name' => 'Huhn neu', 'type' => 'dish', 'servings' => 2, 'keeps_days' => 3, 'items' => [line($huhn, 100, 'protein')],
    ])->assertOk()->assertJsonPath('data.times_cooked', 1)->assertJsonPath('data.rating_avg', 4);

    $this->getJson("/api/v1/shopping-lists/{$list['id']}")->assertJsonCount(count($list['items']), 'data.items');

    $this->deleteJson("/api/v1/recipes/{$a}")->assertUnprocessable();
    $this->deleteJson("/api/v1/ingredients/{$huhn}")->assertUnprocessable();
});

test('Ersatz-Zutat aus einem Plan kann nicht gelöscht werden', function () {
    signIn();
    $group = $this->postJson('/api/v1/substitution-groups', ['name' => 'Geflügel'])->json('data.id');
    $huhn = makeIngredient('Huhn', ['substitution_group_id' => $group]);
    $pute = makeIngredient('Pute', ['substitution_group_id' => $group]);
    $dish = makeRecipe('Pute pur', [line($pute, 100, 'protein')]);
    $this->postJson('/api/v1/plans', ['name' => 'P', 'entries' => [
        ['recipe_id' => $dish, 'portions' => 1, 'substitutions' => [['from_id' => $pute, 'to_id' => $huhn]]],
    ]])->assertCreated();

    $this->deleteJson("/api/v1/ingredients/{$huhn}")->assertUnprocessable();
});

test('Vorrat speichert in der Basiseinheit', function () {
    signIn();
    $milch = makeIngredient('Milch', ['primary_dimension' => 'volume']);

    $this->putJson("/api/v1/pantry/{$milch}", ['amount' => 1, 'unit' => 'l'])->assertOk()->assertJsonPath('data.amount', 1000);
    $this->putJson("/api/v1/pantry/{$milch}", ['amount' => null])->assertOk()->assertJsonPath('data.amount', null);
    $this->getJson('/api/v1/pantry')->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/pantry/{$milch}")->assertNoContent();
});

test('fachliche Fehler geben 422 oder 404', function () {
    signIn();
    $mehl = makeIngredient('Mehl');
    $base = ['name' => 'X', 'type' => 'dish', 'servings' => 1, 'keeps_days' => 1];

    // keine Umrechnung stk -> g
    $this->postJson('/api/v1/recipes', $base + ['items' => [['ingredient_id' => $mehl, 'amount' => 1, 'unit' => 'stk']]])
        ->assertUnprocessable();
    $this->postJson('/api/v1/recipes', $base + ['items' => [line(999, 1)]])->assertNotFound();
    $this->postJson('/api/v1/ingredients', ['name' => 'Mehl', 'category' => 'grain', 'primary_dimension' => 'mass'])
        ->assertUnprocessable();
    $this->getJson('/api/v1/recipes/999')->assertNotFound();
});

test('Baustein-Zyklus wird abgelehnt', function () {
    signIn();
    $salz = makeIngredient('Salz');
    $a = makeRecipe('A', [line($salz, 1)], ['type' => 'component']);
    $b = makeRecipe('B', [['component_id' => $a, 'amount' => 1]], ['type' => 'component']);

    $this->putJson("/api/v1/recipes/{$a}", [
        'name' => 'A', 'type' => 'component', 'servings' => 1, 'keeps_days' => 1,
        'items' => [['component_id' => $b, 'amount' => 1]],
    ])->assertUnprocessable();
});

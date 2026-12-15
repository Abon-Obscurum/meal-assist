<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Infrastructure\Import\PublicHostResolver;

uses(RefreshDatabase::class);

// signIn, makeIngredient, makeRecipe, line stehen in ApiTest.php

function fakeDns(): void
{
    app()->instance(PublicHostResolver::class, new class extends PublicHostResolver
    {
        public function resolve(string $host): string
        {
            return $host === 'intern.test' ? parent::resolve('127.0.0.1') : '93.184.216.34';
        }
    });
}

test('Alias darf nicht zu zwei Zutaten gehören', function () {
    signIn();
    makeIngredient('Lauch', ['aliases' => ['Porree']]);

    $this->postJson('/api/v1/ingredients', ['name' => 'PORREE', 'category' => 'vegetable', 'primary_dimension' => 'mass'])
        ->assertUnprocessable();
});

test('Import liefert eine Vorschau mit zugeordneten Zutaten', function () {
    signIn();
    fakeDns();
    $mehl = makeIngredient('Weizenmehl', ['aliases' => ['Mehl']]);
    $json = json_encode(['@graph' => [['@type' => 'WebPage'], [
        '@type' => ['Recipe'], 'name' => 'Pfannkuchen', 'recipeYield' => '4 Portionen',
        'recipeIngredient' => ['250 g Mehl', '2 Eier'],
        'recipeInstructions' => [['@type' => 'HowToSection', 'itemListElement' => [
            ['@type' => 'HowToStep', 'text' => 'Rühren.'], ['@type' => 'HowToStep', 'text' => 'Backen.'],
        ]]],
    ]]]);
    Http::fake(['*' => Http::response("<script type=\"application/ld+json\">{$json}</script>")]);

    $this->postJson('/api/v1/recipes/import', ['url' => 'https://example.com/r'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Pfannkuchen')
        ->assertJsonPath('data.servings', 4)
        ->assertJsonPath('data.steps', "Rühren.\nBacken.")
        ->assertJsonPath('data.items.0.ingredient_id', $mehl)
        ->assertJsonPath('data.items.1.ingredient_id', null);

    $this->getJson('/api/v1/recipes')->assertJsonCount(0, 'data');
});

test('Import blockiert interne Adressen, auch nach Weiterleitung', function () {
    signIn();
    fakeDns();
    Http::fake(['*' => Http::response('', 302, ['Location' => 'http://intern.test/'])]);

    $this->postJson('/api/v1/recipes/import', ['url' => 'https://example.com/r'])
        ->assertUnprocessable()->assertJsonPath('message', 'Adresse nicht erlaubt');
    Http::assertSentCount(1);
});

test('Zusammenführen hängt alle Verweise um', function () {
    signIn();
    $group = $this->postJson('/api/v1/substitution-groups', ['name' => 'G'])->json('data.id');
    $a = makeIngredient('Zwiebel', ['substitution_group_id' => $group]);
    $b = makeIngredient('Speisezwiebel', ['substitution_group_id' => $group]);
    $dish = makeRecipe('Suppe', [line($b, 100, 'veg')]);
    $this->putJson("/api/v1/pantry/{$a}", ['amount' => 50, 'unit' => 'g'])->assertOk();
    $this->putJson("/api/v1/pantry/{$b}", ['amount' => 70, 'unit' => 'g'])->assertOk();
    $plan = $this->postJson('/api/v1/plans', ['name' => 'P', 'entries' => [
        ['recipe_id' => $dish, 'portions' => 2, 'substitutions' => [['from_id' => $b, 'to_id' => $a]]],
    ]])->assertCreated()->json('data.id');

    $this->postJson("/api/v1/ingredients/{$a}/merge", ['source_id' => $b])
        ->assertOk()->assertJsonPath('data.aliases', ['Speisezwiebel']);

    $this->getJson("/api/v1/ingredients/{$b}")->assertNotFound();
    $this->getJson("/api/v1/recipes/{$dish}")->assertJsonPath('data.items.0.ingredient_id', $a);
    $this->getJson('/api/v1/pantry')->assertJsonCount(1, 'data')->assertJsonPath('data.0.amount', 120);
    $this->getJson("/api/v1/plans/{$plan}")->assertJsonPath('data.entries.0.substitutions', []);
});

test('Zusammenführen mit sich selbst geht nicht', function () {
    signIn();
    $a = makeIngredient('Salz');

    $this->postJson("/api/v1/ingredients/{$a}/merge", ['source_id' => $a])->assertUnprocessable();
});

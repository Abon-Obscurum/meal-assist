<?php

declare(strict_types=1);

namespace Infrastructure\Import;

use Application\Import\ExternalRecipe;
use Domain\Shared\InvalidOperation;

// Liest schema.org/Recipe aus den JSON-LD-Blöcken einer Seite.
final class JsonLdParser
{
    public function parse(string $html): ExternalRecipe
    {
        preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $blocks);

        foreach ($blocks[1] as $json) {
            $recipe = $this->find(json_decode(trim($json), true));
            if ($recipe !== null) {
                return $this->map($recipe);
            }
        }

        throw new InvalidOperation('Kein Rezept auf der Seite gefunden');
    }

    private function find(mixed $node): ?array
    {
        if (! is_array($node)) {
            return null;
        }
        if (in_array('Recipe', (array) ($node['@type'] ?? []), true)) {
            return $node;
        }
        foreach ($node as $child) {
            $found = $this->find($child);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private function map(array $data): ExternalRecipe
    {
        $name = $this->text($data['name'] ?? null);
        if ($name === '') {
            throw new InvalidOperation('Rezept ohne Namen');
        }

        $lines = array_values(array_filter(array_map($this->text(...), (array) ($data['recipeIngredient'] ?? []))));

        $yield = implode(' ', array_filter((array) ($data['recipeYield'] ?? []), is_scalar(...)));
        $servings = preg_match('/\d+/', $yield, $m) && (int) $m[0] > 0 ? (int) $m[0] : null;

        $steps = implode("\n", $this->steps($data['recipeInstructions'] ?? []));

        return new ExternalRecipe($name, $servings, $lines, $steps === '' ? null : $steps);
    }

    // Text, HowToStep oder HowToSection, beliebig verschachtelt
    private function steps(mixed $node): array
    {
        if (is_string($node)) {
            return array_filter([$this->text($node)]);
        }
        if (! is_array($node)) {
            return [];
        }
        if (isset($node['text'])) {
            return $this->steps($node['text']);
        }

        $list = $node['itemListElement'] ?? (array_is_list($node) ? $node : []);

        return array_merge([], ...array_values(array_map($this->steps(...), $list)));
    }

    private function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return trim(strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5)));
    }
}

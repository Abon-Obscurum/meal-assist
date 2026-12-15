<?php

declare(strict_types=1);

namespace Infrastructure\Import;

use Application\Import\ExternalRecipe;
use Application\Ports\RecipeSource;
use Domain\Shared\InvalidOperation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;

final class JsonLdRecipeSource implements RecipeSource
{
    private const MAX_BYTES = 3_000_000;

    private const MAX_REDIRECTS = 3;

    public function __construct(
        private readonly Factory $http,
        private readonly PublicHostResolver $resolver,
        private readonly JsonLdParser $parser,
    ) {}

    public function fetch(string $url): ExternalRecipe
    {
        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            $response = $this->request($url);
            if (! $response->redirect()) {
                if (! $response->successful() || strlen($response->body()) > self::MAX_BYTES) {
                    throw new InvalidOperation('Seite konnte nicht geladen werden');
                }

                return $this->parser->parse($response->body());
            }
            $url = $response->header('Location');
        }

        throw new InvalidOperation('Zu viele Weiterleitungen');
    }

    private function request(string $url): Response
    {
        $parts = parse_url($url) ?: [];
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidOperation('Nur absolute http(s)-Adressen');
        }

        // Schutz vor SSRF: geprüfte IP festnageln, Weiterleitungen selbst prüfen
        $ip = $this->resolver->resolve($host);
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        try {
            return $this->http
                ->withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]]])
                ->withUserAgent('meal-assist')
                ->timeout(10)
                ->get($url);
        } catch (ConnectionException) {
            throw new InvalidOperation('Seite nicht erreichbar');
        }
    }
}

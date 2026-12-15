<?php

declare(strict_types=1);

namespace Infrastructure\Import;

use Domain\Shared\InvalidOperation;

// Löst einen Host auf und lehnt interne Adressen ab.
class PublicHostResolver
{
    public function resolve(string $host): string
    {
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, $flags)) {
                throw new InvalidOperation('Adresse nicht erlaubt');
            }
        }

        return $ips[0] ?? throw new InvalidOperation('Host nicht gefunden');
    }
}

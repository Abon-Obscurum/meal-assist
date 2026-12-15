<?php

declare(strict_types=1);

namespace Domain\Shared;

use DomainException;

// Fachlich unzulässige Aktion, z. B. Zyklus oder benutzte Zutat löschen.
final class InvalidOperation extends DomainException {}

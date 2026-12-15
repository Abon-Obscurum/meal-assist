<?php

declare(strict_types=1);

namespace Domain\Shared;

use DomainException;

// Einheiten verschiedener Dimensionen, z. B. g und ml.
final class IncompatibleUnits extends DomainException {}

<?php

declare(strict_types=1);

namespace Application\Ports;

interface SubstitutionGroupRepository
{
    /** @return list<array{id: int, name: string}> */
    public function all(): array;

    public function exists(int $id): bool;

    /** @return array{id: int, name: string} */
    public function save(?int $id, string $name): array;

    public function delete(int $id): void;
}

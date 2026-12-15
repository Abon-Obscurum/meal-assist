<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\SubstitutionGroupRepository;
use Domain\Shared\NotFound;

final class ManageSubstitutionGroups
{
    public function __construct(private readonly SubstitutionGroupRepository $groups) {}

    public function all(): array
    {
        return $this->groups->all();
    }

    public function save(?int $id, string $name): array
    {
        return $this->groups->save($id, $name);
    }

    public function delete(int $id): void
    {
        if (! $this->groups->exists($id)) {
            throw new NotFound("Gruppe {$id} nicht gefunden");
        }
        $this->groups->delete($id);
    }
}

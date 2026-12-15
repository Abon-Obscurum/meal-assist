<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\SubstitutionGroupRepository;
use Domain\Shared\NotFound;
use Infrastructure\Persistence\Eloquent\SubstitutionGroupModel;

final class EloquentSubstitutionGroupRepository implements SubstitutionGroupRepository
{
    public function all(): array
    {
        return SubstitutionGroupModel::orderBy('name')->get()
            ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])->all();
    }

    public function exists(int $id): bool
    {
        return SubstitutionGroupModel::whereKey($id)->exists();
    }

    public function save(?int $id, string $name): array
    {
        $model = $id === null
            ? new SubstitutionGroupModel
            : (SubstitutionGroupModel::find($id) ?? throw new NotFound("Gruppe {$id} nicht gefunden"));
        $model->fill(['name' => $name])->save();

        return ['id' => $model->id, 'name' => $model->name];
    }

    public function delete(int $id): void
    {
        SubstitutionGroupModel::destroy($id);
    }
}

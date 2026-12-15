<?php

declare(strict_types=1);

namespace Application\Ports;

use Domain\Plan\Plan;

interface PlanRepository
{
    /** @return list<Plan> */
    public function all(): array;

    public function get(int $id): Plan;

    public function save(Plan $plan): Plan;

    public function delete(int $id): void;
}

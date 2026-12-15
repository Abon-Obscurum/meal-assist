<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class PlanRecipeModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'plan_recipes';

    protected function casts(): array
    {
        return ['substitutions' => 'array'];
    }
}

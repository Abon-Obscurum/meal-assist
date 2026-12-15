<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class PlanModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'plans';

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    public function entries()
    {
        return $this->hasMany(PlanRecipeModel::class, 'plan_id')->orderBy('id');
    }
}

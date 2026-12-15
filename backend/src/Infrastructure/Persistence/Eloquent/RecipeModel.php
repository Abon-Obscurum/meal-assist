<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class RecipeModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'recipes';

    protected function casts(): array
    {
        return ['freezable' => 'boolean', 'rating_avg' => 'float', 'last_cooked_at' => 'immutable_datetime'];
    }

    public function items()
    {
        return $this->hasMany(RecipeItemModel::class, 'recipe_id')->orderBy('id');
    }
}

<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class IngredientModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'ingredients';

    protected function casts(): array
    {
        return ['is_staple' => 'boolean', 'package_size' => 'float'];
    }

    public function aliases()
    {
        return $this->hasMany(IngredientAliasModel::class, 'ingredient_id');
    }

    public function units()
    {
        return $this->hasMany(IngredientUnitModel::class, 'ingredient_id');
    }
}

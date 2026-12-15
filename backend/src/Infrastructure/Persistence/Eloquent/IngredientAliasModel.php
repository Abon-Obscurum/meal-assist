<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class IngredientAliasModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'ingredient_aliases';
}

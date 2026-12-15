<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class RecipeItemModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'recipe_items';

    protected function casts(): array
    {
        return ['amount' => 'float', 'optional' => 'boolean'];
    }
}

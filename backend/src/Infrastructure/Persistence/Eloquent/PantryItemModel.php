<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class PantryItemModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'pantry_items';

    protected $primaryKey = 'ingredient_id';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['amount' => 'float', 'opened_at' => 'immutable_datetime'];
    }
}

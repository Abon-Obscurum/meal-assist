<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class ShoppingItemModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'shopping_items';

    protected function casts(): array
    {
        return ['needed' => 'float', 'to_buy' => 'float', 'checked' => 'boolean', 'updated_at' => 'immutable_datetime'];
    }
}

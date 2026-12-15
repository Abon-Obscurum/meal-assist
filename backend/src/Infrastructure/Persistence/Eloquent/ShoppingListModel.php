<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class ShoppingListModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'shopping_lists';

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    public function items()
    {
        return $this->hasMany(ShoppingItemModel::class, 'shopping_list_id')->orderBy('id');
    }
}

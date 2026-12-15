<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class CookLogModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $table = 'cook_logs';

    protected function casts(): array
    {
        return ['cooked_at' => 'immutable_datetime'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ValidFolio extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['purchase_date' => 'date', 'total' => 'decimal:2'];
    }
}

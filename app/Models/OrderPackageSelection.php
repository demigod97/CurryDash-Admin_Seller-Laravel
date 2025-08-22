<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderPackageSelection extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_detail_id', 'package_option_id', 'food_id', 'price', 'quantity',
    ];

    /**
     * Get the Food item associated with this package selection.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function food()
    {
        // This links the 'food_id' column on this model to the 'id' on the Food model.
        return $this->belongsTo(\App\Models\Food::class, 'food_id');
    }
}
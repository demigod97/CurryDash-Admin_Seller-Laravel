<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $casts = [
        'user_id' => 'integer',
        'item_id' => 'integer',
        'package_id' => 'integer',
        'is_guest' => 'boolean',
        'price' => 'float',
        'quantity' => 'integer',
        'add_on_qtys' => 'array',
        'add_on_ids' => 'array',
        'variation' => 'array',
        'options' => 'array',
    ];

    protected $fillable = [
        'user_id',
        'item_id',
        'package_id',
        'is_guest',
        'add_on_ids',
        'add_on_qtys',
        'item_type',
        'price',
        'quantity',
        'variation',
        'options', 
    ];

    /**
     * Defines the relationship between a Cart item and a Package.
     *
     * A cart item that is a package BELONGS TO one Package.
     * This allows us to retrieve package details (like name, image)
     * directly from the cart object.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function package()
    {
        return $this->belongsTo(\App\Models\Package::class, 'package_id');
    }

    /**
     * Defines the polymorphic relationship to an item.
     * This is an explicit definition to avoid namespace resolution issues.
     */
    public function item()
    {
        // This tells the relationship the exact name of the columns to use.
        // It's the most robust way to define a polymorphic relationship.
        return $this->morphTo(__FUNCTION__, 'item_type', 'item_id');
    }
}

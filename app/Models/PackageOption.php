<?php

namespace App\Models;

use App\Models\Food;
use App\Models\PackageConfiguration;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_configuration_id', 'food_id', 'additional_charge',
    ];

    /**
     * @description Relationship: Option belongs to configuration
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function configuration()
    {
        return $this->belongsTo(PackageConfiguration::class, 'package_configuration_id');
    }

    /**
     * @description Relationship: Option references a food item
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function food()
    {
        return $this->belongsTo(Food::class, 'food_id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_id', 'group_title', 'min_choices', 'max_choices', 'sort_order',
    ];

    /**
     * @description Relationship: Configuration belongs to a package
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @description Relationship: Configuration has many options
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function options()
    {
        return $this->hasMany(PackageOption::class);
    }
}
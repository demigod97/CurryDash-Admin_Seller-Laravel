<?php

namespace App\Models;

use App\CentralLogics\Helpers;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id', 'name', 'description', 'image', 'images', 'base_price', 'status',
    ];

    protected $casts = [
        'images' => 'array', // Automatically convert the 'images' column to and from a PHP array
    ];

    /**
     * @description Relationship: A package has many configuration groups
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function configurations()
    {
        return $this->hasMany(PackageConfiguration::class)->orderBy('sort_order');
    }

    /**
     * @description Scope active packages
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    /**
     * Get the full URL for the package's image.
     *
     * This is a Laravel accessor that creates a "virtual" property `image_full_url` on the model.
     * It intelligently constructs the complete, publicly accessible URL for the image by
     * checking the application's central storage configuration for this model.
     *
     * If a specific storage disk (e.g., S3, DigitalOcean) is configured for this package's
     * image, it will use that. Otherwise, it defaults to the local 'public' disk.
     *
     * @return string|null The fully qualified URL to the image, or null if no image is set.
     */
    public function getImageFullUrlAttribute()
    {
        // Retrieve the raw image filename from the database (e.g., 'my-image.png').
        $value = $this->image;

        // Check if this model instance has any associated records in the 'storages' table.
        // The null coalescing operator `?? []` prevents errors if the relationship is not loaded.
        if (count($this->storage ?? []) > 0) {
            foreach ($this->storage as $storage) {
                // Find the specific storage configuration for the 'image' attribute.
                if ($storage['key'] == 'image') {
                    // Use the central helper to build the URL with the configured disk (e.g., 's3').
                    return Helpers::get_full_url('package', $value, $storage['value']);
                }
            }
        }
        
        // If no specific storage record is found, default to using the 'public' disk.
        return Helpers::get_full_url('package', $value, 'public');
    }
}
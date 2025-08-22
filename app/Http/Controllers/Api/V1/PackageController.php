<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    /**
     * @description List active packages for a specific restaurant.
     *              Payload is kept minimal for performance on the menu list.
     * @param int $restaurantId The ID of the restaurant.
     * @return \Illuminate\Http\JsonResponse
     */
    public function listByRestaurant($restaurantId)
    {
        if (!$restaurantId) {
            return response()->json(['errors' => 'Restaurant ID is required.'], 400);
        }

        $packages = Package::active()
            ->where('restaurant_id', $restaurantId)
            ->select('id', 'name', 'description', 'image', 'base_price')
            ->latest()
            ->paginate(10); // Paginate for performance

        return response()->json($packages);
    }

    /**
     * @description Show full details for a single active package,
     *              including its nested configurations and options with food details.
     * @param int $id The ID of the package.
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $package = Package::active()
            ->with([
                'configurations' => function($q){ 
                    $q->orderBy('sort_order'); 
                }, 
                // Eager load all nested relationships for efficiency
                'configurations.options.food' => function($query) {
                    // Select only the necessary columns from the food table
                    $query->select('id', 'name', 'description', 'image'); 
                }
            ])
            ->find($id);
        
        if(!$package) {
            return response()->json(['errors' => 'Package not found.'], 404);
        }

        return response()->json($package);
    }
}
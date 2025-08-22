<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Cart;
use App\Models\Food;
use App\Models\Item;
use App\Models\AddOn;
use App\Models\Package;
use App\Models\ItemCampaign;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\VariationOption;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AddPackageToCartRequest;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    public function get_carts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user() ? 'nullable' : 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request->user() ? $request->user()->id : $request['guest_id'];
        $is_guest = $request->user() ? 0 : 1;
        
        // Eager load the 'package' relationship for performance.
        $carts = Cart::with('package')->where('user_id', $user_id)->where('is_guest', $is_guest)->get()
            ->map(function ($data) {

                if ($data->item_type === 'package' && $data->package_id) {
                    // This block formats a package cart item.
                    $package_details_from_json = json_decode($data->options, true);
                    
                    $data->item = [
                        'id' => $data->package_id,
                        'name' => $package_details_from_json['package_name'] ?? ($data->package ? $data->package->name : 'Package'),
                        'description' => $data->package->description ?? '',
                        'image' => $data->package ? $data->package->image_full_url : null,
                        'price' => $data->price,
                        'is_package' => true,
                        'restaurant_id' => $data->package?->restaurant_id,
                    ];

                    $variations_for_ui = [];
                    foreach (($package_details_from_json['selections'] ?? []) as $group) {
                        $variation_group = ['name' => $group['group_title'], 'type' => 'multi', 'values' => []];
                        foreach (($group['options'] ?? []) as $option) {
                            $variation_group['values'][] = ['label' => $option['name'], 'optionPrice' => (string)$option['additional_charge']];
                        }
                        $variations_for_ui[] = $variation_group;
                    }
                    $data->variations = $variations_for_ui;
                    
                    // Standardize empty fields.
                    $data->add_on_ids = [];
                    $data->add_on_qtys = [];
                } 
                else {
                    // This is original, working logic for regular food items. It is untouched.
                    $data->add_on_ids = json_decode($data->add_on_ids, true);
                    $data->add_on_qtys = json_decode($data->add_on_qtys, true);
                    $data->variations = json_decode($data->variations, true);
                    $data->item = Helpers::cart_product_data_formatting($data->item, $data->variations, $data->add_on_ids, $data->add_on_qtys, false, app()->getLocale());
                }
                
                // Clean up any raw data fields that the mobile app doesn't need.
                unset($data->options, $data->package, $data->variation_options);
                
                return $data;
            });
            
        return response()->json($carts, 200);
    }

    public function add_to_cart(Request $request)
    {
        $user_id = $request->user() ? $request->user()->id : $request->guest_id;
        $is_guest = $request->user() ? 0 : 1;
        
        if ($request->has('package_id') || $request->item_type === 'package') {
            $validator = Validator::make($request->all(), [
                'guest_id' => $request->user() ? 'nullable' : 'required|integer',
                'package_id' => 'required|integer|exists:packages,id',
                'quantity' => 'required|integer|min:1',
                'selections' => 'required|array|min:1',
                'selections.*.configuration_id' => 'required|integer|exists:package_configurations,id',
                'selections.*.option_ids' => 'present|array',
                'selections.*.option_ids.*' => 'integer|exists:package_options,id',
            ]);
            if ($validator->fails()) { return response()->json(['errors' => Helpers::error_processor($validator)], 403); }
            $package = Package::active()->with(['configurations.options.food'])->findOrFail($request->package_id);
            $selections = collect($request->selections);
            $configMap = $package->configurations->keyBy('id');
            $allOptionsInPackage = $package->configurations->flatMap(fn($c) => $c->options)->keyBy('id');
            $total_addon_price = 0;
            $enriched_selections_for_json = [];
            foreach ($selections as $selection) {
                $config_id = $selection['configuration_id'];
                $option_ids = collect($selection['option_ids'] ?? []);
                $config = $configMap->get($config_id);
                if (!$config || $option_ids->count() < $config->min_choices || $option_ids->count() > $config->max_choices) { return response()->json(['errors' => [['code' => 'config_rules', 'message' => "Choice validation failed for group '{$config->group_title}'."]]], 422); }
                $enriched_group = ['group_title' => $config->group_title, 'options' => []];
                foreach ($option_ids as $opt_id) {
                    $option = $allOptionsInPackage->get($opt_id);
                    if ($option && $option->package_configuration_id == $config->id) {
                        $total_addon_price += $option->additional_charge;
                        $enriched_group['options'][] = ['name' => $option->food->name ?? 'N/A', 'additional_charge' => (float) $option->additional_charge];
                    }
                }
                if (!empty($enriched_group['options'])) {
                    $enriched_selections_for_json[] = $enriched_group;
                }
            }
            $unit_price = (float) $package->base_price + (float) $total_addon_price;
            $cart = new Cart();
            $cart->user_id = $user_id;
            $cart->is_guest = $is_guest;
            $cart->item_id = null;
            $cart->package_id = $package->id;
            $cart->price = $unit_price;
            $cart->quantity = $request->quantity;
            $cart->options = json_encode(['package_name' => $package->name, 'selections' => $enriched_selections_for_json]);
            $cart->item_type = 'package';
            $cart->variations = '[]';
            $cart->add_on_ids = '[]';
            $cart->add_on_qtys = '[]';
            $cart->variation_options = '[]';
            $cart->save();
        } 
        else {
            // Your original, untouched working food logic
            $validator = Validator::make($request->all(), [
                'guest_id' => $request->user ? 'nullable' : 'required|integer',
                'item_id' => 'required|integer', 'model' => 'required|string|in:Food,ItemCampaign',
                'price' => 'required|numeric', 'variation_options' => 'nullable|array',
                'quantity' => 'required|integer|min:1',
            ]);
            if ($validator->fails()) { return response()->json(['errors' => Helpers::error_processor($validator)], 403); }
            $model = $request->model === 'Food' ? 'App\Models\Food' : 'App\Models\ItemCampaign';
            $item = $request->model === 'Food' ? Food::find($request->item_id) : ItemCampaign::find($request->item_id);
            $cart = Cart::where('item_id',$request->item_id)->where('item_type',$model)->where('variations',json_encode($request->variations))->where('user_id', $user_id)->where('is_guest',$is_guest)->first();
            if($cart){ return response()->json(['errors' => [['code' => 'cart_item', 'message' => translate('messages.Item_already_exists')]]], 403); }
            if($item?->maximum_cart_quantity && ($request->quantity>$item->maximum_cart_quantity)){ return response()->json(['errors' => [['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]]], 403); }
            if($request->model === 'Food'){
                $addonAndVariationStock= Helpers::addonAndVariationStockCheck(product:$item,quantity: $request->quantity,add_on_qtys:($request->add_on_qtys ?? []), variation_options: $request?->variation_options,add_on_ids:($request->add_on_ids ?? []));
                if(data_get($addonAndVariationStock, 'out_of_stock') != null) { return response()->json(['errors' => [['code' => 'stock_out', 'message' => data_get($addonAndVariationStock, 'out_of_stock') ]]], 403); }
            }
            $cart = new Cart();
            $cart->user_id = $user_id;
            $cart->item_id = $request->item_id;
            $cart->is_guest = $is_guest;
            $cart->add_on_ids = json_encode($request->add_on_ids ?? []);
            $cart->add_on_qtys = json_encode($request->add_on_qtys ?? []);
            $cart->item_type = $model;
            $cart->price = $request->price;
            $cart->quantity = $request->quantity;
            $cart->variations = json_encode($request->variations ?? []);
            $cart->variation_options = json_encode($request?->variation_options ?? []);
            $cart->save();
        }

        
        $carts = Cart::with(['package', 'item'])->where('user_id', $user_id)->where('is_guest', $is_guest)->get()
            ->map(function ($data) {
                if ($data->item_type === 'package' && $data->package_id) {
                    $package_details = json_decode($data->options, true);
                    $variations_for_ui = [];
                    foreach (($package_details['selections'] ?? []) as $group) {
                        $variation_group = ['name' => $group['group_title'], 'type' => 'multi', 'values' => []];
                        foreach (($group['options'] ?? []) as $option) { $variation_group['values'][] = ['label' => $option['name'], 'optionPrice' => (string)$option['additional_charge']]; }
                        $variations_for_ui[] = $variation_group;
                    }
                    $data->variations = $variations_for_ui;
                    $data->add_on_ids = []; $data->add_on_qtys = [];
                    $data->item = [
                        'id' => $data->package_id,
                        'name' => $package_details['package_name'] ?? ($data->package ? $data->package->name : 'Package'),
                        'image' => $data->package ? $data->package->image_full_url : null,
                        'price' => $data->price, 'is_package' => true,
                        'restaurant_id' => $data->package?->restaurant_id,
                    ];
                } else {
                    $data->add_on_ids = json_decode($data->add_on_ids, true);
                    $data->add_on_qtys = json_decode($data->add_on_qtys, true);
                    $data->variations = json_decode($data->variations, true);
                    $data->item = Helpers::cart_product_data_formatting($data->item, $data->variations, $data->add_on_ids, $data->add_on_qtys, false, app()->getLocale());
                }
                return $data;
            });

        return response()->json($carts, 200);
    }

    public function update_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required',
            'guest_id' => $request->user() ? 'nullable' : 'required|integer', // Changed to integer
            'price' => 'nullable|numeric', // Price is determined by config, so can be nullable
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request->user() ? $request->user()->id : $request['guest_id'];
        $is_guest = $request->user() ? 0 : 1;
        $cart = Cart::find($request->cart_id);

        // Only perform these checks if it is a standard food or campaign item.
        if ($cart->item_type !== 'package') {
            $item = $cart->item_type === 'App\Models\Food' ? Food::find($cart->item_id) : ItemCampaign::find($cart->item_id);
            if($item->maximum_cart_quantity && ($request->quantity > $item->maximum_cart_quantity)){
                return response()->json(['errors' => [['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]]], 403);
            }

            if( $cart->item_type === 'App\Models\Food'){
                $addonAndVariationStock = Helpers::addonAndVariationStockCheck( product:$item, quantity: $request->quantity, add_on_qtys:json_decode($cart->add_on_qtys, true), variation_options: json_decode($cart->variation_options, true), add_on_ids:json_decode($cart->add_on_ids, true));

                if(data_get($addonAndVariationStock, 'out_of_stock') != null) {
                    return response()->json(['errors' => [['code' => 'stock_out', 'message' => data_get($addonAndVariationStock, 'out_of_stock') ]]], 403);
                }
            }
        }
        
        // This logic works for BOTH packages and regular food
        $cart->quantity = $request->quantity;
        
        // For packages, price shouldn't be updated here. It's fixed on add.
        if ($cart->item_type !== 'package' && $request->has('price')) {
            $cart->price = $request->price;
            // We also need to update add_ons and variations if your UI supports re-configuring an item.
            $cart->add_on_ids = $request->has('add_on_ids') ? json_encode($request->add_on_ids) : $cart->add_on_ids;
            $cart->variations = $request->has('variations') ? json_encode($request->variations) : $cart->variations;
        }

        $cart->save();
        
        // Return the updated, fully formatted cart
        return $this->get_carts($request);
    }

    public function remove_cart_item(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required',
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request->user ? $request->user->id : $request['guest_id'];
        $is_guest = $request->user ? 0 : 1;

        $cart = Cart::find($request->cart_id);
        $cart->delete();

        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->get()
        ->map(function ($data) {
            $data->add_on_ids = json_decode($data->add_on_ids,true);
            $data->add_on_qtys = json_decode($data->add_on_qtys,true);
            $data->variations = json_decode($data->variations,true);
			$data->item = Helpers::cart_product_data_formatting($data->item, $data->variations,$data->add_on_ids,
            $data->add_on_qtys, false, app()->getLocale());
            return $data;
		});
        return response()->json($carts, 200);
    }

    public function remove_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request->user ? $request->user->id : $request['guest_id'];
        $is_guest = $request->user ? 0 : 1;

        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->get();

        foreach($carts as $cart){
            $cart->delete();
        }


        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->get()
        ->map(function ($data) {
            $data->add_on_ids = json_decode($data->add_on_ids,true);
            $data->add_on_qtys = json_decode($data->add_on_qtys,true);
            $data->variations = json_decode($data->variations,true);
			$data->item = Helpers::cart_product_data_formatting($data->item, $data->variations,$data->add_on_ids,
            $data->add_on_qtys, false, app()->getLocale());
            return $data;
		});
        return response()->json($carts, 200);
    }

    public function add_to_cart_multiple(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_list' => 'required',
        ]);

        $user_id = $request->user ? $request->user->id : $request['guest_id'];
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

            foreach($request->item_list as $single_item){


                $model = $single_item['model'] === 'Food' ? 'App\Models\Food' : 'App\Models\ItemCampaign';
                $item = $single_item['model'] === 'Food' ? Food::find($single_item['item_id']) : ItemCampaign::find($single_item['item_id']);

                $cart = Cart::where('item_id',$single_item['item_id'])->where('item_type',$model)->where('variations',json_encode($single_item['variations']))->where('user_id', $user_id)->where('is_guest',0)->first();

                if($cart){
                    return response()->json([
                        'errors' => [
                            ['code' => 'cart_item', 'message' => translate('messages.Item_already_exists')]
                        ]
                    ], 403);
                }

                if($item->maximum_cart_quantity && ($single_item['quantity']>$item->maximum_cart_quantity)){
                    return response()->json([
                        'errors' => [
                            ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                        ]
                    ], 403);
                }


                if($single_item['model'] === 'Food'){
                    $addonAndVariationStock= Helpers::addonAndVariationStockCheck(product:$item,quantity: $single_item['quantity'],add_on_qtys:$single_item['add_on_qtys'], variation_options: $single_item['variation_options'],add_on_ids:$single_item['add_on_ids'] );

                        if(data_get($addonAndVariationStock, 'out_of_stock') != null) {
                            return response()->json([
                                'errors' => [
                                    ['code' => 'stock_out', 'message' => data_get($addonAndVariationStock, 'out_of_stock') ],
                                ]
                            ], 403);
                        }
                }

                $cart = new Cart();
                $cart->user_id =$request->user->id;
                $cart->item_id = $single_item['item_id'];
                $cart->is_guest = 0;
                $cart->add_on_ids = json_encode($single_item['add_on_ids']);
                $cart->add_on_qtys = json_encode($single_item['add_on_qtys']);
                $cart->item_type = $single_item['model'];
                $cart->price = $single_item['price'];
                $cart->quantity = $single_item['quantity'];
                $cart->variations = json_encode($single_item['variations']);
                $cart->variation_options =  data_get($single_item,'variation_options',[] ) != null ? json_encode(data_get($single_item,'variation_options',[] )) : json_encode([]);

                $cart->save();

                $item->carts()->save($cart);
            }

        $carts = Cart::where('user_id', $user_id)->where('is_guest',0)->get()
        ->map(function ($data) {
            $data->add_on_ids = json_decode($data->add_on_ids,true);
            $data->add_on_qtys = json_decode($data->add_on_qtys,true);
            $data->variations = json_decode($data->variations,true);
			$data->item = Helpers::cart_product_data_formatting($data->item, $data->variations,$data->add_on_ids,
            $data->add_on_qtys, false, app()->getLocale());
            return $data;
		});
        return response()->json($carts, 200);
    }


}

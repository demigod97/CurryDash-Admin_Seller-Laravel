<?php
namespace App\Http\Controllers\Vendor;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\PackageStoreRequest;
use App\Http\Controllers\Vendor\PackageUpdateRequest;
use App\Models\Package;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $vendor = auth('vendor')->user();
        $restaurantId = $vendor->restaurants->first()->id ?? null;

        $query = Package::where('restaurant_id', $restaurantId);

        if ($request->has('q') && !empty($request->q)) {
            $query->where('name', 'like', "%{$request->q}%");
        }
        $packages = $query->latest()->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'view' => view('vendor-views.package.partials._table', compact('packages'))->render()
            ]);
        }
        return view('vendor-views.package.list', compact('packages'));
    }

    public function store(PackageStoreRequest $request)
    {
        $vendor = auth('vendor')->user();
        $restaurantId = $vendor->restaurants->first()->id ?? null;
        abort_if(!$restaurantId, 403, 'Could not find a restaurant for this vendor.');

        $cover_image_name = null;
        if ($request->hasFile('image')) {
            $cover_image_name = Helpers::upload('package/', 'png', $request->file('image'));
        }

        $extra_image_names = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $img) {
                $extra_image_names[] = Helpers::upload('package/', 'png', $img);
            }
        }

        DB::transaction(function () use ($request, $restaurantId, $cover_image_name, $extra_image_names) {
            $package = Package::create([
                'restaurant_id' => $restaurantId,
                'name' => $request->string('name'),
                'description' => $request->input('description'),
                'base_price' => $request->input('base_price'),
                'status' => $request->status,
                'image' => $cover_image_name,
                'images' => $extra_image_names
            ]);

            $configurations = $request->configurations ?? [];
            foreach ($configurations as $index => $cfg) {
                $configuration = $package->configurations()->create([
                    'group_title' => $cfg['group_title'],
                    'min_choices' => $cfg['min_choices'],
                    'max_choices' => $cfg['max_choices'],
                    'sort_order' => $index,
                ]);

                foreach ($cfg['options'] ?? [] as $opt) {
                    $configuration->options()->create([
                        'food_id' => $opt['food_id'],
                        'additional_charge' => $opt['additional_charge'] ?? 0,
                    ]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => translate('messages.package_created_successfully')
        ], 200);
    }

    public function update(PackageUpdateRequest $request, Package $package)
    {
        $this->authorizeOwnership($package);

        $cover_image_name = $package->image;
        if ($request->hasFile('image')) {
            if ($package->image) {
                Helpers::delete('package/' . $package->image);
            }
            $cover_image_name = Helpers::upload('package/', 'png', $request->file('image'));
        }

        $extra_image_names = $package->images;
        if ($request->hasFile('images')) {
            if (is_array($package->images)) {
                foreach ($package->images as $img) {
                    Helpers::delete('package/' . $img);
                }
            }
            $extra_image_names = [];
            foreach ($request->file('images') as $img) {
                $extra_image_names[] = Helpers::upload('package/', 'png', $img);
            }
        }
        
        DB::transaction(function () use ($request, $package, $cover_image_name, $extra_image_names) {
            $package->fill($request->only(['name', 'description', 'base_price', 'status']))->save();
            // This ensures status is handled correctly from the form request boolean
            $package->status = $request->status;
            // Update image fields
            $package->image = $cover_image_name;
            $package->images = $extra_image_names;
            $package->save();

            // This is your working upsert logic for configurations
            $incoming = collect($request->input('configurations', []));
            $existing = $package->configurations()->with('options')->get();

            $configIdsToKeep = [];
            foreach ($incoming as $idx => $cfg) {
                if (!empty($cfg['id'])) {
                    $conf = $existing->firstWhere('id', (int)$cfg['id']);
                    if ($conf) {
                        $conf->update([
                            'group_title' => $cfg['group_title'], 'min_choices' => $cfg['min_choices'],
                            'max_choices' => $cfg['max_choices'], 'sort_order' => $cfg['sort_order'] ?? $idx,
                        ]);
                        $configIdsToKeep[] = $conf->id;
                    }
                } else {
                    $conf = $package->configurations()->create([
                        'group_title' => $cfg['group_title'], 'min_choices' => $cfg['min_choices'],
                        'max_choices' => $cfg['max_choices'], 'sort_order' => $cfg['sort_order'] ?? $idx,
                    ]);
                    $configIdsToKeep[] = $conf->id;
                }
                
                $optionsIncoming = collect($cfg['options'] ?? []);
                $optionsExisting = $conf->options()->get();
                $optIdsToKeep = [];
                foreach ($optionsIncoming as $opt) {
                    if (!empty($opt['id'])) {
                        $existingOpt = $optionsExisting->firstWhere('id', (int)$opt['id']);
                        if ($existingOpt) {
                            $existingOpt->update(['food_id' => $opt['food_id'], 'additional_charge' => $opt['additional_charge'] ?? 0]);
                            $optIdsToKeep[] = $existingOpt->id;
                        }
                    } else {
                        $newOpt = $conf->options()->create(['food_id' => $opt['food_id'], 'additional_charge' => $opt['additional_charge'] ?? 0]);
                        $optIdsToKeep[] = $newOpt->id;
                    }
                }
                $conf->options()->whereNotIn('id', $optIdsToKeep)->delete();
            }
            $package->configurations()->whereNotIn('id', $configIdsToKeep)->delete();
        });

        Toastr::success(translate('messages.package_updated_successfully'));
        return redirect()->route('vendor.package.page.list');
    }

    public function destroy(Package $package)
    {
        $this->authorizeOwnership($package);
        DB::transaction(function () use ($package) {
            // Delete associated images from storage first
            if($package->image){
                Helpers::delete('package/' . $package->image);
            }
            if(is_array($package->images)){
                foreach ($package->images as $img) {
                    Helpers::delete('package/' . $img);
                }
            }
            // Now delete from DB
            $package->configurations()->each(function ($c) { $c->options()->delete(); });
            $package->configurations()->delete();
            $package->delete();
        });
        Toastr::success(translate('messages.package_deleted_successfully'));
        return back();
    }

    public function searchFoods(Request $request)
    {
        $vendor = auth('vendor')->user();
        $restaurantId = $vendor->restaurants->first()->id ?? null;
        $q = (string) $request->get('q', '');

        $foods = \DB::table('food')
            ->select('id', 'name', 'price', 'image')
            ->where('restaurant_id', $restaurantId)
            ->when($q, fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')->limit(20)->get();
        return response()->json($foods);
    }

    private function authorizeOwnership(Package $package): void
    {
        $vendorRestaurantId = auth('vendor')->user()->restaurants->first()->id ?? null;
        abort_unless((int)$package->restaurant_id === (int)$vendorRestaurantId, 403, 'This action is unauthorized.');
    }
}
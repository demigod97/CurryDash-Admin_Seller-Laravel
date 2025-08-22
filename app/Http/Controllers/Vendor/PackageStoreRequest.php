<?php

namespace App\Http\Controllers\Vendor;

use Illuminate\Foundation\Http\FormRequest;

class PackageStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('vendor')->check(); // Check if a vendor is logged in
    }

    /**
     * @description Validation rules for creating a package with configurations and options
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif', 'max:2048'], // Validate the cover image
            'images' => ['nullable', 'array'],                                        // Validate the container for extra images
            'images.*' => ['image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
            'configurations' => ['array'],
            'configurations.*.group_title' => ['required', 'string', 'max:191'],
            'configurations.*.min_choices' => ['required', 'integer', 'min:0'],
            'configurations.*.max_choices' => ['required', 'integer', 'min:1'],
            'configurations.*.sort_order' => ['nullable', 'integer'],
            'configurations.*.options' => ['array'],
            'configurations.*.options.*.food_id' => ['required', 'integer'],
            'configurations.*.options.*.additional_charge' => ['nullable', 'numeric', 'min:0'],
        ];

        
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // 1. Decode the configurations JSON string into a proper array.
        $configurations = json_decode($this->configurations, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $this->merge([
                'configurations' => $configurations,
            ]);
        }

        // 2. Convert the 'status' checkbox value ('on' or null) into a boolean.
        $this->merge([
            'status' => $this->has('status') && $this->status == 'on',
        ]);
    }
}
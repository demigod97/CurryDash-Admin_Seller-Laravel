<?php

namespace App\Http\Controllers\Vendor;

use Illuminate\Foundation\Http\FormRequest;

class PackageUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('vendor')->check();
    }

    /**
     * @description Validation rules for updating a package with configurations and options
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'base_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', 'boolean'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
            'images' => ['sometimes', 'nullable', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
            'configurations' => ['array'],
            'configurations.*.id' => ['nullable', 'integer'],
            'configurations.*.group_title' => ['required', 'string', 'max:191'],
            'configurations.*.min_choices' => ['required', 'integer', 'min:0'],
            'configurations.*.max_choices' => ['required', 'integer', 'min:1'],
            'configurations.*.sort_order' => ['nullable', 'integer'],
            'configurations.*.options' => ['array'],
            'configurations.*.options.*.id' => ['nullable', 'integer'],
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
        // Only decode 'configurations' if it's a string. If it's already an array, do nothing.
        if (is_string($this->configurations)) {
            $configurations = json_decode($this->configurations, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $this->merge(['configurations' => $configurations]);
            }
        }
        
        // Handle the 'status' checkbox
        if ($this->has('status')) {
            $this->merge(['status' => $this->status == 'on']);
        } else {
            // If the checkbox is unchecked, FormData doesn't send it at all.
            // We need to explicitly set it to false for the 'boolean' validation rule.
            $this->merge(['status' => false]);
        }
    }
}
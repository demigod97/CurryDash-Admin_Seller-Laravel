@extends('layouts.vendor.app')
@section('title', $package ? translate('messages.edit_package') : translate('messages.create_package'))

@push('css_or_js')
    {{-- Add any specific CSS if needed later --}}
@endpush

@section('content')

<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-header-title">
            <span class="page-header-icon">
                <img src="{{dynamicAsset('public/assets/admin/img/edit.png')}}" class="w--26" alt="">
            </span>
            <span>
                {{ $package ? translate('messages.edit_package') : translate('messages.create_package') }}
            </span>
        </h1>
    </div>
    <!-- End Page Header -->
    <form id="package-form" novalidate data-redirect-url="{{ route('vendor.package.page.list') }}">
        @csrf 
        <input type="hidden" name="redirect_url" value="{{ route('vendor.package.page.list') }}">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="card-title">{{ translate('messages.package_information') }}</h5>
            </div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ translate('messages.name') }}</label>
                    <input type="text" class="form-control" name="name" value="{{ $package->name ?? '' }}" required placeholder="{{ translate('messages.package_name_placeholder') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ translate('messages.base_price') }}</label>
                    <input type="number" step="0.01" min="0" class="form-control" name="base_price" value="{{ $package?->base_price ?? '0.00' }}" required placeholder="10.00">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ translate('messages.description') }}</label>
                    <textarea class="form-control" rows="3" name="description" placeholder="{{ translate('messages.package_description_placeholder') }}">{{ $package->description ?? '' }}</textarea>
                </div>
                
                <div class="col-md-6 d-flex align-items-center mt-5">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="status" id="status-checkbox" {{ ($package?->status ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="status-checkbox">{{ translate('messages.active') }}</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="card-title">
                    {{ translate('messages.package_images') }}
                    <small class="text-muted">({{ translate('messages.ratio') }} 1:1)</small>
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label">{{ translate('messages.cover_image') }} <small class="text-danger">*</small></label>
                    {{-- This uses the built-in uploader component from your theme --}}
                    @php($cover_image = $package->image ?? null)
                    <div class="custom-file">
                        <input type="file" name="image" id="customFileEg1" class="custom-file-input" accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*" onchange="previewFile(this, 'viewer-cover')">
                        <label class="custom-file-label" for="customFileEg1">{{translate('messages.choose_file')}}</label>
                    </div>
                    <div class="text-center mt-3">
                    <img class="img--170 border rounded" id="viewer-cover" 
                    src="{{ $cover_image ? asset('storage/package/' . $cover_image) : dynamicAsset('public/assets/admin/img/900x400/img1.jpg') }}"
                    onerror="this.src='{{dynamicAsset('public/assets/admin/img/900x400/img1.jpg')}}'" 
                    alt="image"/>
                    </div>
                </div>
                <hr>
                <div class="mb-2">
                    <label class="form-label">{{ translate('messages.extra_images') }}</label>
                    {{-- This is the multi-file uploader component --}}
                    @php($extra_images = $package?->images ?? [])
                    <div id="coba">
                        {{-- Plsaceholder for JS uploader --}}
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">{{ translate('messages.configuration_groups') }}</h5>
            <button type="button" class="btn btn--primary" id="add-group">{{ translate('messages.add_group') }}</button>
        </div>

        <div id="groups-container">
            <!-- Dynamic groups will be added here by JavaScript -->
        </div>

        <div class="d-flex justify-content-end gap-3 mt-3">
            <button type="reset" class="btn btn-secondary">{{ translate('messages.reset') }}</button>
            <button type="submit" class="btn btn--primary">{{ translate('messages.submit') }}</button>
        </div>
    </form>
</div>
@endsection

@push('script_2')
    <script src="{{dynamicAsset('public/assets/admin/js/spartan-multi-image-picker.js')}}"></script>

    
    <script type="text/javascript">
        "use strict";

        $(function () {
            console.log("PHP package->images variable is:", @json($package?->images));
            // This initializes the uploader plugin. This part is correct.
            $("#coba").spartanMultiImagePicker({
                fieldName: 'images[]',
                maxCount: 4,
                rowHeight: '170px',
                groupClassName: 'col-3',
                placeholderImage: { image: '{{dynamicAsset("public/assets/admin/img/400x400/img2.jpg")}}', width: '100%' },
                dropFileLabel: "Drop Here",
                onExtensionErr: () => toastr.error('{{ translate("messages.please_only_input_png_or_jpg_type_file") }}'),
                onSizeErr: () => toastr.error('{{ translate("messages.file_size_too_big") }}'),
            });

            // --- THIS IS THE CORRECTED LOGIC ---
            // Create a clean JavaScript array to hold the image data.
            let images_to_load = [];

            // Use a Blade foreach loop to directly .push() into the JavaScript array.
            // This avoids all potential syntax and scope errors.
            @if($package && is_array($package->images))
                @foreach($package->images as $img_path)
                    @if(!empty($img_path))
                        images_to_load.push({
                            // We use the EXACT SAME asset() path structure that works for the cover image.
                            "path": "{{ asset('storage/package/' . $img_path) }}",
                            "name": "{{ $img_path }}"
                        });
                    @endif
                @endforeach
            @endif
            
            // If the array has images, pass it to the uploader plugin.
            if (images_to_load.length > 0) {
                $("#coba").data('coba').addRows(images_to_load);
            }
        });

        // This function for the cover image preview is correct and unchanged.
        function previewFile(input, viewer_id){
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = (e) => $('#' + viewer_id).attr('src', e.target.result);
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
    
    {{-- This script block prepares and passes all other data to our builder --}}
    <script>
        window.__PACKAGE__ = @json($package ? $package->load('configurations.options') : null);
        window.__ENDPOINTS__ = {
            searchFoods: '{{ route('vendor.package.search-foods') }}',
            store: '{{ route('vendor.package.store') }}',
            update: '{{ $package ? route('vendor.package.update', $package->id) : '' }}'
        };
        @php($translations = [
            'no_groups_added_yet' => translate('messages.no_groups_added_yet'),
            'remove_group' => translate('messages.remove_group'),
            'group_title' => translate('messages.group_title'),
            'group_title_placeholder' => translate('messages.group_title_placeholder'),
            'min_choices' => translate('messages.min_choices'),
            'max_choices' => translate('messages.max_choices'),
            'no_options_added_yet' => translate('messages.no_options_added_yet'),
            'search_food_placeholder' => translate('messages.search_for_food'),
            'food_name' => translate('messages.food_name'),
            'additional_charge' => translate('messages.additional_charge'),
            'actions' => translate('messages.actions'),
            'no_food_found' => translate('messages.no_food_found')
        ])
        window.__TRANSLATIONS__ = @json($translations);
    </script>
    
    {{-- This loads our main builder script, deferred to run last --}}
    <script src="{{ dynamicAsset('public/assets/admin/js/package-builder.js') }}" defer></script>
@endpush
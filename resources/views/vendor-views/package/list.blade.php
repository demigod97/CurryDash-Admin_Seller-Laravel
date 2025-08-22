@extends('layouts.vendor.app')
@section('title', translate('messages.packages'))

@section('content')
<div class="content container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ translate('messages.packages') }}</h3>
    <a href="{{ route('vendor.package.page.create') }}" class="btn btn--primary">{{ translate('messages.create_package') }}</a>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <form id="package-search-form" class="row g-2">
        @csrf
        <div class="col-sm-6 col-md-4">
          <input type="search" name="q" class="form-control" placeholder="{{ translate('messages.search_packages') }}">
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn--primary">{{ translate('messages.search') }}</button>
        </div>
      </form>
    </div>
  </div>

  <div id="table-div">
    {{-- The table will be loaded here via AJAX --}}
  </div>
</div>
@endsection

{{-- START MODAL --}}
<div class="modal fade" id="image-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="image-modal-title">Image Preview</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="image-modal-preview" class="mw-100 border">
            </div>
        </div>
    </div>
</div>
{{-- END MODAL --}}

@push('script_2')
<script>
    "use strict";

    // This function will now be globally available to be called by `onclick`
    function showImageModal(imageUrl, imageTitle) {
        document.getElementById('image-modal-preview').setAttribute('src', imageUrl);
        document.getElementById('image-modal-title').textContent = imageTitle;
        $('#image-modal').modal('show');
    }

    // This block handles all the other page interactions like AJAX loading and deleting
    $(document).on('ready', function () {
        // Initial load
        loadTableData('{{ route('vendor.package.list') }}');

        // Search form submission
        $('#package-search-form').on('submit', function (e) {
            e.preventDefault();
            var searchUrl = '{{ route('vendor.package.list') }}' + '?q=' + $(this).find('input[name=q]').val();
            loadTableData(searchUrl);
        });
    });

    function loadTableData(url) {
        $.ajax({
            url: url,
            type: 'GET',
            beforeSend: function () {
                $('#table-div').html('<div class="text-center p-5"><h4>Loading...</h4></div>');
            },
            success: function (data) {
                $('#table-div').html(data.view);
            },
            error: function () {
                $('#table-div').html('<div class="text-center p-5"><h4>Failed to load data.</h4></div>');
            }
        });
    }

    // Event listener for the delete confirmation
    $(document).on('click', '.js-delete', function (e) {
      e.preventDefault();
      const packageId = $(this).data('id');
      const deleteUrl = `{{ url('restaurant-panel/package/delete') }}/${packageId}`;

      Swal.fire({
          title: '{{ translate('messages.are_you_sure') }}',
          text: '{{ translate('messages.you_wont_be_able_to_revert_this') }}',
          type: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#3085d6',
          cancelButtonColor: '#d33',
          confirmButtonText: '{{ translate('messages.yes_delete_it') }}',
          showLoaderOnConfirm: true,
          preConfirm: () => {
              return $.ajax({
                  url: deleteUrl,
                  type: 'POST',
                  data: {
                      _token: '{{ csrf_token() }}',
                      _method: 'DELETE'
                  },
                  error: function (xhr) {
                      Swal.showValidationMessage(`{{ translate('messages.request_failed') }}: ${xhr.statusText}`);
                  }
              });
          },
          allowOutsideClick: () => !Swal.isLoading()
      }).then((result) => {
          if (result.value) {
              Swal.fire({
                  title: '{{ translate('messages.deleted') }}',
                  text: '{{ translate('messages.package_has_been_deleted') }}',
                  type: 'success'
              });
              loadTableData('{{ route('vendor.package.list') }}');
          }
      });
    });
</script>
@endpush
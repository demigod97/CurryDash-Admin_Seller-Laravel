<div class="card">
  <div class="table-responsive">
  <table class="table table-hover">
    <thead class="thead-light">
    <tr>
        <th>{{translate('messages.#')}}</th>
        <th>{{translate('messages.image')}}</th>
        <th>{{translate('messages.name')}}</th>
        <th>{{translate('messages.base_price')}}</th>
        <th>{{translate('messages.status')}}</th>
        <th class="text-center">{{translate('messages.actions')}}</th>
    </tr>
    </thead>
      <tbody>
      @foreach($packages as $key=>$package)
          <tr>
              <td>{{$key+$packages->firstItem()}}</td>

              {{-- ========== START: MODIFIED SECTION ========== --}}
              <td>
                  @php($imageUrl = \App\CentralLogics\Helpers::get_full_url('package', $package['image'], 'public') ?? dynamicAsset('public/assets/admin/img/160x160/img2.jpg'))
                  
                  {{-- This link now uses a simple onclick event --}}
                  <a href="javascript:void(0)" onclick="showImageModal('{{ $imageUrl }}', '{{ addslashes($package['name']) }}')">
                      <img src="{{ $imageUrl }}"
                            onerror="this.src='{{dynamicAsset('public/assets/admin/img/160x160/img2.jpg')}}'"
                            {{-- This style tag makes the image smaller and look better --}}
                            style="height: 60px; width: 60px; object-fit: cover; border-radius: 5px;"
                            alt="Package image">
                  </a>
              </td>
              {{-- ========== END: MODIFIED SECTION ========== --}}
              
              <td>
                  <span class="d-block font-size-sm text-body">
                      {{ Str::limit($package['name'], 20, '...') }}
                  </span>
              </td>
              <td>{{ \App\CentralLogics\Helpers::format_currency($package->base_price) }}</td>
              <td>
                <label class="toggle-switch toggle-switch-sm" for="status-{{$package['id']}}">
                    <input type="checkbox" class="toggle-switch-input"
                           onclick="alert('Status update feature to be implemented')"
                           id="status-{{$package['id']}}" {{ $package['status'] ? 'checked' : '' }}>
                    <span class="toggle-switch-label"><span class="toggle-switch-indicator"></span></span>
                </label>
              </td>
              <td class="text-center">
                    <a href="{{ route('vendor.package.page.edit', $package['id']) }}" class="btn btn-sm btn-outline-primary"><i class="tio-edit"></i></a>
                    <a href="javascript:" class="btn btn-sm btn-outline-danger js-delete" data-id="{{ $package['id'] }}"><i class="tio-delete"></i></a>
              </td>
          </tr>
      @endforeach
    </tbody>
</table>
  </div>
  @if(count($packages) !== 0)
  <hr>
  <div class="card-footer page-area">
      {!! $packages->links() !!}
  </div>
  @endif
</div>
<div class="selected-product">
    <div class="product-badge w-100">
        <i class="las la-check"></i>
    </div>
    <div class="d-flex justify-content-between align-items-start mb-2">
        <h6 class="mb-0 pr-3">{{ $product->name }}</h6>
        <button type="button" 
                class="btn btn-sm btn-icon btn-soft-danger rounded-circle btn-remove-product" 
                data-position="{{ $position }}"
                title="{{ translate('Remove') }}">
            <i class="las la-times"></i>
        </button>
    </div>
    <div class="d-flex align-items-center">
        <img src="{{ $product->thumbnail_img ? uploaded_asset($product->thumbnail_img) : asset('assets/img/placeholder.jpg') }}" 
             class="rounded mr-3" 
             width="64" 
             height="64" 
             style="object-fit: cover;">
        <div>
            <div class="mt-1">
                <small class="text-muted">
                    {{ translate('Position') }}: 
                    {{ $position === 'left' ? translate('Main Featured') : translate('Side Featured') }}
                </small>
            </div>
        </div>
    </div>
</div>
